<?php

namespace App\Domain\AI\Services;

use App\Domain\AI\Contracts\AIServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AICVService implements AIServiceInterface
{
    protected string $modelVersion = 'cv-spatial-opencv-v2.5';

    protected function pythonBinary(): string
    {
        $configured = env('AI_PYTHON_BINARY');
        if (is_string($configured) && $configured !== '') {
            return str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured);
        }

        // Laragon di Windows tidak selalu mewarisi PATH dari pemasang Python.
        // Gunakan instalasi lokal yang ada bila tersedia.
        $windowsPython = getenv('LOCALAPPDATA')
            ? getenv('LOCALAPPDATA') . '\\Programs\\Python\\Python310\\python.exe'
            : '';

        return $windowsPython && file_exists($windowsPython) ? $windowsPython : 'python';
    }

    /**
     * Inferensi klasifikasi dan diagnosa dimensi teknis kerusakan infrastruktur
     * Menggunakan Computer Vision OpenCV & Spatial Geometry Perspective Analysis.
     */
    public function classifyInfrastructureDamage(UploadedFile|string $file): array
    {
        return $this->classifyMultipleImages([$file]);
    }

    /**
     * Inferensi multi-foto gabungan (multi-angle consensus)
     */
    public function classifyMultipleImages(array $files, bool $roadOnly = false): array
    {
        $paths = [];
        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $paths[] = $file->getRealPath();
            } elseif (is_string($file) && file_exists($file)) {
                $paths[] = $file;
            }
        }

        if (empty($paths)) {
            return $this->getUnverifiedFallback();
        }

        // Gunakan Gemini Vision jika GEMINI_API_KEY tersedia (dari CMS Pengaturan Sistem atau .env)
        $provider = strtolower((string) \App\Models\SystemSetting::get('ai_cv_provider', env('AI_CV_PROVIDER', 'gemini')));
        $geminiKey = trim((string) \App\Models\SystemSetting::get('gemini_api_key', env('GEMINI_API_KEY', '')));
        if ($geminiKey !== '' && in_array($provider, ['gemini', 'auto'], true)) {
            $geminiResult = $this->classifyWithGemini($paths, $geminiKey, $roadOnly);
            if (is_array($geminiResult)) {
                return $geminiResult;
            }
        }

        try {
            $scriptPath = base_path('app/Domain/AI/Scripts/ai_analyzer.py');

            if (file_exists($scriptPath)) {
                $escapedArgs = array_map('escapeshellarg', $paths);
                // Ruas panjang hanya boleh dinilai sebagai kerusakan badan jalan,
                // sehingga PJU/trotoar tidak dapat mengubah kategorinya.
                // Ai_analyzer.py membaca flag ini untuk mengunci kategori ke kerusakan badan
                // jalan; tanpa diteruskan, laporan ruas panjang bisa dinilai PJU/trotoar.
                $command = escapeshellarg($this->pythonBinary()) . ' ' . escapeshellarg($scriptPath)
                    . ' ' . implode(' ', $escapedArgs) . ($roadOnly ? ' --road-only' : '') . ' 2>&1';
                $output = shell_exec($command);

                if ($output) {
                    $trimmed = trim($output);
                    $json = json_decode($trimmed, true);
                    if (!is_array($json)) {
                        $start = strpos($trimmed, '{');
                        $end = strrpos($trimmed, '}');
                        if ($start !== false && $end !== false && $end > $start) {
                            $json = json_decode(substr($trimmed, $start, $end - $start + 1), true);
                        }
                    }
                    if (is_array($json) && !isset($json['error']) && isset($json['category_id'])) {
                        return $json;
                    }
                    Log::warning("AICVService non-json output: " . substr($output, 0, 500));
                }
            }
        } catch (\Throwable $e) {
            Log::error("AICVService Python Execution failed: " . $e->getMessage());
        }

        // Jangan pernah menebak foto sebagai jalan ketika model gagal dijalankan.
        // Pengguna harus melihat bahwa foto belum dapat diverifikasi.
        return $this->getUnverifiedFallback();
    }

    /**
     * Kompres foto maksimal 768px JPEG sebelum dikirim ke Gemini agar cepat & hemat token.
     */
    protected function compressImageForGemini(string $path): ?array
    {
        $bytes = @file_get_contents($path);
        if ($bytes === false) {
            return null;
        }

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $img = @imagecreatefromstring($bytes);
            if ($img !== false) {
                $w = imagesx($img);
                $h = imagesy($img);
                $maxDim = 768;
                if ($w > $maxDim || $h > $maxDim) {
                    $scale = $maxDim / max($w, $h);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                    $resized = imagecreatetruecolor($nw, $nh);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($img);
                    $img = $resized;
                }
                ob_start();
                imagejpeg($img, null, 75);
                $compressed = ob_get_clean();
                imagedestroy($img);
                if (is_string($compressed) && $compressed !== '') {
                    return ['mime_type' => 'image/jpeg', 'data' => base64_encode($compressed)];
                }
            }
        }

        $mime = @mime_content_type($path) ?: 'image/jpeg';
        return ['mime_type' => $mime, 'data' => base64_encode($bytes)];
    }

    /**
     * Klasifikasi & validasi foto infrastruktur menggunakan Google Gemini Vision.
     * Dipakai bersama untuk klasifikasi awal, verifikasi otomatis, dan validasi hasil kerja.
     */
    protected function classifyWithGemini(array $paths, string $apiKey, bool $roadOnly = false): ?array
    {
        $model = trim((string) \App\Models\SystemSetting::get('gemini_model', env('GEMINI_MODEL', 'gemini-3.5-flash-lite')));
        if ($model === '') {
            $model = 'gemini-3.5-flash-lite';
        }

        $parts = [];
        // Maksimal 2 foto terkompresi agar respons cepat (<3 detik) & hemat token.
        foreach (array_slice($paths, 0, 2) as $path) {
            $inline = $this->compressImageForGemini($path);
            if ($inline !== null) {
                $parts[] = ['inline_data' => $inline];
            }
        }

        if (empty($parts)) {
            return null;
        }

        $categoryRule = $roadOnly
            ? 'category_id=1.'
            : 'category_id: 1=Jalan & Jembatan, 3=Fasilitas Umum Lainnya (PJU/lampu jalan, drainase, trotoar, taman, rambu).';

        $prompt = "Triase foto aduan infrastruktur publik (standar SDI Kementerian PUPR). Kembalikan JSON murni:\n"
            . '{"is_valid_infrastructure":bool,"is_damaged":bool,"is_corridor_view":bool,"category_id":1|3,"road_authority":"KABUPATEN"|"PROVINSI"|"NASIONAL"|"DESA","confidence":0..1,"severity_level":0..3,"damage_type":"minor"|"major","damage_detail":"1 kalimat singkat ID","suggested_title":"maks 50 char ID","suggested_road_condition":"singkat ID"}' . "\n"
            . "ATURAN KETAT:\n"
            . "1. is_valid_infrastructure=false & is_damaged=false jika foto kerumunan/orang/motor di SPBU, selfie, layar, game, ruangan, atau tidak jelas menampilkan kerusakan fisik jalan/jembatan/PJU/drainase/fasum.\n"
            . "2. severity_level mengikuti SDI PUPR: 0=Baik, 1=Rusak Ringan (SDI 50-100: retak halus/pelepasan butiran/lubang kecil dangkal permukaan), 2=Rusak Sedang (SDI 100-150: retak buaya/alur roda/amblas ringan/lubang sedang), 3=Rusak Berat (SDI >150: lubang besar dalam/beton atau aspal pecah hancur hingga fondasi/longsor).\n"
            . "3. BEDAKAN severity_level vs damage_type (bentuk laporan): is_corridor_view=true HANYA jika foto diambil dari sudut pandang luas memanjang sepanjang badan/samping jalan melihat ke kejauhan sehingga tampak keseluruhan bentangan ruas jalan rusak terus-menerus. Jika foto close-up atau menunduk ke bawah yang hanya menyorot 1 titik lubang, retakan lokal, atau paving/beton pecah setempat, WAJIB is_corridor_view=false dan damage_type=\"minor\" (Kerusakan Titik), MESKIPUN severity_level=3 (Rusak Berat).\n"
            . "4. damage_type=\"major\" (Ruas Panjang >=500m) HANYA boleh jika category_id=1 DAN is_corridor_view=true. Selain itu WAJIB damage_type=\"minor\".\n"
            . $categoryRule;

        $parts[] = ['text' => $prompt];

        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
            $http = Http::timeout(20);
            if (PHP_OS_FAMILY === 'Windows') {
                $http = $http->withoutVerifying();
            }
            $response = $http->post($url, [
                'contents' => [
                    ['parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature'      => 0.1,
                    'maxOutputTokens'  => 240,
                    'responseMimeType' => 'application/json',
                ],
            ]);

            if (! $response->successful()) {
                Log::warning('AICVService Gemini HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 300));
                return null;
            }

            $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $parsed = json_decode(trim($text), true);
            if (! is_array($parsed)) {
                $start = strpos($text, '{');
                $end = strrpos($text, '}');
                if ($start !== false && $end !== false && $end > $start) {
                    $parsed = json_decode(substr($text, $start, $end - $start + 1), true);
                }
            }

            if (! is_array($parsed) || ! isset($parsed['category_id'])) {
                return null;
            }

            $isValid = (bool) ($parsed['is_valid_infrastructure'] ?? false);
            $categoryId = $roadOnly ? 1 : ((int) $parsed['category_id'] === 1 ? 1 : 3);
            $severityLevel = $isValid ? max(0, min(3, (int) ($parsed['severity_level'] ?? 1))) : 0;
            $isDamaged = $isValid && (bool) ($parsed['is_damaged'] ?? ($severityLevel > 0));
            $severityText = match (true) {
                ! $isValid                           => 'BUKAN INFRASTRUKTUR',
                ! $isDamaged || $severityLevel === 0 => 'BAIK',
                $severityLevel >= 3                  => 'BERAT',
                $severityLevel === 2                 => 'SEDANG',
                default                              => 'RINGAN',
            };

            $authority = strtoupper((string) ($parsed['road_authority'] ?? 'KABUPATEN'));
            if (! in_array($authority, ['KABUPATEN', 'PROVINSI', 'NASIONAL', 'DESA'], true)) {
                $authority = 'KABUPATEN';
            }

            $isCorridorView = (bool) ($parsed['is_corridor_view'] ?? false);
            $resolvedDamageType = ($categoryId === 1 && $isCorridorView && ($parsed['damage_type'] ?? 'minor') === 'major')
                ? 'major'
                : 'minor';
            $sdiCategory = match (true) {
                ! $isValid || ! $isDamaged || $severityLevel === 0 => 'Kondisi Baik',
                $severityLevel >= 3                                => 'Rusak Berat (SDI > 150)',
                $severityLevel === 2                               => 'Rusak Sedang (SDI 100-150)',
                default                                            => 'Rusak Ringan (SDI 50-100)',
            };

            return [
                'is_valid_infrastructure'  => $isValid,
                'is_damaged'               => $isDamaged,
                'is_corridor_view'         => $isCorridorView,
                'category_id'              => $categoryId,
                'category_label'           => $categoryId === 3 ? 'Fasilitas Umum Lainnya' : 'Jalan & Jembatan',
                'road_authority'           => $authority,
                'confidence'               => round(max(0.0, min(1.0, (float) ($parsed['confidence'] ?? 0.85))), 2),
                'severity_level'           => $severityLevel,
                'severity_text'            => $severityText,
                'sdi_category'             => $sdiCategory,
                'damage_type'              => $resolvedDamageType,
                'damage_detail'            => (string) ($parsed['damage_detail'] ?? ''),
                'suggested_title'          => (string) ($parsed['suggested_title'] ?? ''),
                'suggested_road_condition' => (string) ($parsed['suggested_road_condition'] ?? ''),
                'llm_description'          => (string) ($parsed['damage_detail'] ?? ''),
                'model_version'            => $model,
            ];
        } catch (\Throwable $e) {
            Log::warning('AICVService Gemini exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Validasi akhir hasil perbaikan dengan membandingkan foto SEBELUM (aduan) dan SESUDAH (perbaikan)
     * menggunakan Gemini Vision: cek kesamaan lokasi + apakah kerusakan sudah tuntas diperbaiki.
     */
    public function validateRepairBeforeAfter(array $beforePaths, array $afterPaths, ?float $distanceMeters = null): ?array
    {
        $provider = strtolower((string) \App\Models\SystemSetting::get('ai_cv_provider', env('AI_CV_PROVIDER', 'gemini')));
        $apiKey = trim((string) \App\Models\SystemSetting::get('gemini_api_key', env('GEMINI_API_KEY', '')));
        if ($apiKey === '' || ! in_array($provider, ['gemini', 'auto'], true)) {
            return null;
        }

        $model = trim((string) \App\Models\SystemSetting::get('gemini_model', env('GEMINI_MODEL', 'gemini-3.5-flash-lite')));
        if ($model === '') {
            $model = 'gemini-3.5-flash-lite';
        }

        $beforeInline = ! empty($beforePaths) ? $this->compressImageForGemini($beforePaths[0]) : null;
        $afterInline = ! empty($afterPaths) ? $this->compressImageForGemini($afterPaths[0]) : null;
        if (! $beforeInline || ! $afterInline) {
            return null;
        }

        $distInfo = $distanceMeters !== null ? ('Jarak GPS foto perbaikan dari titik aduan: ' . round($distanceMeters, 1) . ' meter.') : '';
        $prompt = "PERINGATAN AUDITOR KETAT: Kamu adalah auditor mutu Dinas PUPR. JANGAN PERNAH berasumsi Foto 2 sudah diperbaiki!\n"
            . "Foto 1 adalah foto SEBELUM (kerusakan dilaporkan). Foto 2 adalah foto yang diklaim sebagai SESUDAH (bukti perbaikan). {$distInfo}\n"
            . "Petugas terkadang memfoto ulang lokasi rusak yang SAMA dari sudut sedikit berbeda TANPA memperbaikinya.\n"
            . "Kembalikan JSON murni dengan 5 kriteria wajib:\n"
            . '{"same_location":bool,"has_visible_repair_work":bool,"damage_still_visible":bool,"is_duplicate_or_unchanged":bool,"repair_quality_score":0..100,"confidence":0..1,"notes":"1 kalimat alasan tegas ID"}' . "\n"
            . "ATURAN PENILAIAN WAJIB:\n"
            . "1. same_location=true jika lingkungan/objek latar Foto 2 berada di lokasi sama dengan Foto 1; false jika jelas lokasi berbeda.\n"
            . "2. has_visible_repair_work=true HANYA jika terlihat jelas material/pekerjaan perbaikan baru (aspal hot-mix/cold-mix baru, cor semen/beton baru rata, paving baru rapi, lampu PJU menyala/baru, drainase bersih). WAJIB false jika tidak ada perubahan fisik perbaikan.\n"
            . "3. damage_still_visible=true jika lubang, retakan buaya, beton pecah, atau kerusakan utama dari Foto 1 MASIH TERLIHAT di Foto 2 (meski sudut kamera sedikit bergeser).\n"
            . "4. is_duplicate_or_unchanged=true jika kondisi kerusakan Foto 2 hampir sama/belum berubah dari Foto 1.\n"
            . "5. repair_quality_score: 0-25 jika kerusakan masih ada/belum diperbaiki; 30-75 jika perbaikan baru sebagian/tidak rapi; 80-100 HANYA jika kerusakan lama benar-benar hilang dan tertutup perbaikan baru yang rapi.";

        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
            $http = Http::timeout(25);
            if (PHP_OS_FAMILY === 'Windows') {
                $http = $http->withoutVerifying();
            }

            $response = $http->post($url, [
                'contents' => [[
                    'parts' => [
                        ['inline_data' => $beforeInline],
                        ['inline_data' => $afterInline],
                        ['text' => $prompt],
                    ],
                ]],
                'generationConfig' => [
                    'temperature'      => 0.0,
                    'maxOutputTokens'  => 260,
                    'responseMimeType' => 'application/json',
                ],
            ]);

            if (! $response->successful()) {
                return null;
            }

            $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $parsed = json_decode(trim($text), true);
            if (! is_array($parsed)) {
                $start = strpos($text, '{');
                $end = strrpos($text, '}');
                if ($start !== false && $end !== false && $end > $start) {
                    $parsed = json_decode(substr($text, $start, $end - $start + 1), true);
                }
            }
            if (! is_array($parsed) || ! array_key_exists('has_visible_repair_work', $parsed)) {
                return null;
            }

            $sameLocation       = (bool) ($parsed['same_location'] ?? false);
            $hasVisibleRepair   = (bool) ($parsed['has_visible_repair_work'] ?? false);
            $damageStillVisible = (bool) ($parsed['damage_still_visible'] ?? true);
            $isUnchanged        = (bool) ($parsed['is_duplicate_or_unchanged'] ?? true);
            $qualityScore       = max(0, min(100, (int) ($parsed['repair_quality_score'] ?? 0)));

            $isRepaired = $sameLocation
                && $hasVisibleRepair
                && ! $damageStillVisible
                && ! $isUnchanged
                && $qualityScore >= 80;

            return [
                'same_location'             => $sameLocation,
                'has_visible_repair_work'   => $hasVisibleRepair,
                'damage_still_visible'      => $damageStillVisible,
                'is_duplicate_or_unchanged' => $isUnchanged,
                'repair_quality_score'      => $qualityScore,
                'is_repaired'               => $isRepaired,
                'confidence'                => round($isRepaired ? max(0.0, min(1.0, $qualityScore / 100)) : 0.0, 2),
                'notes'                     => (string) ($parsed['notes'] ?? ''),
                'model_version'             => $model,
            ];
        } catch (\Throwable $e) {
            Log::warning('AICVService Gemini before/after exception: ' . $e->getMessage());
            return null;
        }
    }

    protected function getUnverifiedFallback(): array
    {
        return [
            'is_valid_infrastructure'  => false,
            'is_damaged'               => false,
            'category_id'              => 1,
            'category_label'           => 'Foto Belum Terverifikasi',
            'confidence'               => 0,
            'severity_level'           => 0,
            'severity_text'            => 'BELUM DAPAT DIVERIFIKASI',
            'damage_type'              => 'Analisis Foto Tidak Tersedia',
            'damage_detail'            => 'Foto tidak dapat diverifikasi oleh AI. Silakan coba kembali atau unggah foto jalan yang jelas.',
            'suggested_title'          => '',
            'suggested_road_condition' => '',
            'llm_description'          => '',
            'model_version'            => $this->modelVersion,
        ];
    }
}
