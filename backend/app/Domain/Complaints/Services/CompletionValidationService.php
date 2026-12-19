<?php

namespace App\Domain\Complaints\Services;

use App\Domain\AI\Services\AICVService;
use App\Models\AiAssessment;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use App\Models\Notification;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Validasi hasil kerja tanpa operator (keputusan rapat).
 *
 * Dua syarat wajib, keduanya harus lolos:
 *  1. Foto bukti diambil di dalam radius aduan (ditegakkan PhotoRadiusGuard saat unggah)
 *     dan sudah ber-watermark waktu + koordinat.
 *  2. AI tidak lagi mendeteksi kerusakan pada foto tersebut.
 *
 * Lolos -> COMPLETED otomatis. Kerusakan masih terdeteksi -> REVISION_REQUIRED.
 * AI tidak bisa dijalankan -> WAITING_VERIFICATION (antrean operator), supaya petugas
 * tidak terjebak mengunggah ulang hanya karena layanan AI mati.
 */
class CompletionValidationService
{
    /** Ambang bawaan; bisa diubah lewat system_settings.ai_completion_threshold tanpa deploy. */
    public const COMPLETE_THRESHOLD = 0.80;

    public function threshold(): float
    {
        return (float) SystemSetting::get('ai_completion_threshold', self::COMPLETE_THRESHOLD);
    }

    public function __construct(private readonly AICVService $aiService) {}

    /**
     * @return bool true bila laporan otomatis dinyatakan selesai oleh AI.
     */
    /** @return string COMPLETED | REVISION_REQUIRED | WAITING_VERIFICATION */
    public function validate(Complaint $complaint, ?int $actorId = null): string
    {
        $paths = $complaint->photos()
            ->where('type', 'resolution_after')
            ->latest('id')
            ->pluck('storage_key')
            ->map(fn ($key) => Storage::disk('public')->path($key))
            ->filter(fn ($path) => is_file($path))
            ->values()
            ->all();

        if (empty($paths)) {
            $this->markRevision($complaint, $actorId, 'foto bukti pengerjaan tidak ditemukan. Unggah ulang foto dari lokasi.');

            return 'REVISION_REQUIRED';
        }

        $beforePaths = $complaint->photos()
            ->where(function ($q) {
                $q->whereNull('type')->orWhere('type', '!=', 'resolution_after');
            })
            ->pluck('storage_key')
            ->map(fn ($key) => Storage::disk('public')->path($key))
            ->filter(fn ($path) => is_file($path))
            ->values()
            ->all();

        $afterPhoto = $complaint->photos()->where('type', 'resolution_after')->latest('id')->first();
        $distanceMeters = null;
        if ($afterPhoto && $afterPhoto->taken_lat !== null && $afterPhoto->taken_lon !== null && $complaint->latitude !== null && $complaint->longitude !== null) {
            $distanceMeters = app(PhotoRadiusGuard::class)->distanceMeters(
                (float) $complaint->latitude,
                (float) $complaint->longitude,
                (float) $afterPhoto->taken_lat,
                (float) $afterPhoto->taken_lon
            );
        }

        // Utamakan perbandingan AI Gemini (foto sebelum vs sesudah + kesamaan lokasi & radius)
        $pairResult = ! empty($beforePaths)
            ? $this->aiService->validateRepairBeforeAfter($beforePaths, $paths, $distanceMeters)
            : null;

        if (is_array($pairResult)) {
            $sameLocation       = (bool) ($pairResult['same_location'] ?? false);
            $hasVisibleRepair   = (bool) ($pairResult['has_visible_repair_work'] ?? false);
            $damageStillVisible = (bool) ($pairResult['damage_still_visible'] ?? true);
            $isUnchanged        = (bool) ($pairResult['is_duplicate_or_unchanged'] ?? true);
            $qualityScore       = (int) ($pairResult['repair_quality_score'] ?? 0);
            $isRepaired         = (bool) ($pairResult['is_repaired'] ?? false);
            $score              = ($sameLocation && $isRepaired) ? round($qualityScore / 100, 2) : 0.0;

            AiAssessment::create([
                'complaint_id' => $complaint->id,
                'model'        => (string) ($pairResult['model_version'] ?? 'gemini-3.5-flash-lite'),
                'task'         => 'COMPLETION_VALIDATION',
                'result_json'  => array_merge($pairResult, ['distance_meters' => $distanceMeters]),
                'confidence'   => $score,
            ]);

            if (! $sameLocation) {
                $this->markRevision(
                    $complaint,
                    $actorId,
                    'AI mendeteksi foto hasil kerja tidak berada pada lokasi yang sama dengan foto aduan awal. ' . ($pairResult['notes'] ?? '')
                );
                return 'REVISION_REQUIRED';
            }

            if ($isUnchanged || ! $hasVisibleRepair) {
                $this->markRevision(
                    $complaint,
                    $actorId,
                    'AI mendeteksi belum ada perubahan/pekerjaan perbaikan nyata dibanding foto aduan awal (skor mutu: ' . $qualityScore . '/100). ' . ($pairResult['notes'] ?? '')
                );
                return 'REVISION_REQUIRED';
            }

            if ($damageStillVisible || ! $isRepaired || $score < $this->threshold()) {
                $this->markRevision(
                    $complaint,
                    $actorId,
                    'AI masih mendeteksi sisa kerusakan pada foto hasil kerja (skor mutu: ' . $qualityScore . '/100). ' . ($pairResult['notes'] ?? 'Perbaiki hingga tuntas lalu ambil ulang foto di lokasi.')
                );
                return 'REVISION_REQUIRED';
            }
        } else {
            try {
                $result = $this->aiService->classifyMultipleImages($paths);
            } catch (\Throwable $e) {
                Log::warning('Validasi AI hasil kerja gagal: ' . $e->getMessage());
                $this->markAiUnavailable($complaint, $actorId, 'layanan AI gagal dijalankan.');

                return 'WAITING_VERIFICATION';
            }

            $aiFallback = is_array($result) && (($result['category_label'] ?? '') === 'Foto Belum Terverifikasi');
            if (! is_array($result) || $aiFallback || ! isset($result['category_id'])) {
                $this->markAiUnavailable($complaint, $actorId, 'foto hasil kerja belum dapat dinilai AI.');

                return 'WAITING_VERIFICATION';
            }

            // Skor sederhana dan dapat dipertanggungjawabkan: kerusakan hilang = 1, masih ada = 0.
            if (($result['is_valid_infrastructure'] ?? false) !== true) {
                $this->markRevision($complaint, $actorId, 'foto bukti tidak memperlihatkan infrastruktur yang dapat dinilai.');

                return 'REVISION_REQUIRED';
            }

            $stillDamaged = ($result['is_damaged'] ?? true) !== false;
            $score = $stillDamaged ? 0.0 : 1.0;

            AiAssessment::create([
                'complaint_id' => $complaint->id,
                'model'        => (string) ($result['model_version'] ?? 'cv-spatial-opencv-v2.5'),
                'task'         => 'COMPLETION_VALIDATION',
                'result_json'  => $result,
                'confidence'   => $score,
            ]);

            if ($score < $this->threshold()) {
                $this->markRevision(
                    $complaint,
                    $actorId,
                    'AI masih mendeteksi kerusakan pada foto hasil kerja. Perbaiki lalu ambil ulang foto di lokasi.'
                );

                return 'REVISION_REQUIRED';
            }
        }

        DB::transaction(function () use ($complaint, $actorId, $score) {
            ComplaintStateMachine::validateTransition('WAITING_VERIFICATION', 'COMPLETED');
            $affected = Complaint::whereKey($complaint->getKey())
                ->where('status', 'WAITING_VERIFICATION')
                ->update([
                    'status'                    => 'COMPLETED',
                    'completion_verified_by_ai' => true,
                ]);

            if ($affected !== 1) {
                throw new \App\Domain\Complaints\Exceptions\InvalidStatusTransitionException(
                    'Laporan tidak lagi menunggu validasi. Muat ulang data sebelum mencoba lagi.'
                );
            }

            $complaint->latestDisposition?->update(['status' => 'COMPLETED']);
            if ($complaint->latestDisposition) {
                $complaint->latestDisposition->status = 'COMPLETED';
            }

            // Fitur "log aktivitas" Super Admin perlu jejak validasi AI, bukan hanya riwayat status.
            AuditLog::create([
                'actor_id'    => $actorId,
                'action'      => 'COMPLETION_VALIDATED_BY_AI',
                'entity_type' => Complaint::class,
                'entity_id'   => $complaint->id,
                'before_json' => ['status' => 'WAITING_VERIFICATION'],
                'after_json'  => [
                    'status'          => 'COMPLETED',
                    'ai_score'        => $score,
                    'threshold'       => $this->threshold(),
                    'radius_m'        => $complaint->radius_m,
                    'photo_in_radius' => true,
                ],
                'ip'          => request()->ip(),
            ]);

            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'from_status'  => 'WAITING_VERIFICATION',
                'to_status'    => 'COMPLETED',
                'note'         => 'Divalidasi otomatis: foto bukti berada dalam radius aduan dan AI tidak lagi mendeteksi kerusakan.',
                'changed_by'   => $actorId,
            ]);

            Notification::create([
                'user_id'   => $complaint->user_id,
                'type'      => 'COMPLAINT_COMPLETED',
                'title'     => 'Laporan Selesai (Validasi AI)',
                'body'      => "Laporan #{$complaint->public_code} dinyatakan selesai setelah foto hasil kerja lolos pemeriksaan AI.",
                'data_json' => [
                    'complaint_id' => $complaint->id,
                    'public_code'  => $complaint->public_code,
                ],
            ]);
        });

        return 'COMPLETED';
    }

    /**
     * AI tidak bisa memeriksa bukti (layanan mati / keluaran tidak terbaca).
     * Status TIDAK diubah: laporan tetap WAITING_VERIFICATION dan menunggu operator.
     * Hanya jejak audit yang ditulis karena tidak ada transisi status.
     */
    private function markAiUnavailable(Complaint $complaint, ?int $actorId, string $reason): void
    {
        AuditLog::create([
            'actor_id'    => $actorId,
            'action'      => 'COMPLETION_AI_UNAVAILABLE',
            'entity_type' => Complaint::class,
            'entity_id'   => $complaint->id,
            'before_json' => ['status' => 'WAITING_VERIFICATION'],
            'after_json'  => ['status' => 'WAITING_VERIFICATION', 'reason' => $reason],
            'ip'          => request()->ip(),
        ]);
    }

    /**
     * Pekerjaan belum lolos: kembalikan langsung ke petugas tanpa menunggu operator.
     */
    private function markRevision(Complaint $complaint, ?int $actorId, string $reason): void
    {
        DB::transaction(function () use ($complaint, $actorId, $reason) {
            ComplaintStateMachine::validateTransition('WAITING_VERIFICATION', 'REVISION_REQUIRED');
            $affected = Complaint::whereKey($complaint->getKey())
                ->where('status', 'WAITING_VERIFICATION')
                ->update([
                    'status'                    => 'REVISION_REQUIRED',
                    'completion_verified_by_ai' => false,
                ]);

            if ($affected !== 1) {
                throw new \App\Domain\Complaints\Exceptions\InvalidStatusTransitionException(
                    'Laporan tidak lagi menunggu validasi. Muat ulang data sebelum mencoba lagi.'
                );
            }

            $complaint->latestDisposition?->update(['status' => 'REVISION_REQUIRED']);

            ComplaintStatusHistory::create([
                'complaint_id' => $complaint->id,
                'from_status'  => 'WAITING_VERIFICATION',
                'to_status'    => 'REVISION_REQUIRED',
                'note'         => 'Dikembalikan otomatis oleh sistem: ' . $reason,
                'changed_by'   => $actorId,
            ]);

            AuditLog::create([
                'actor_id'    => $actorId,
                'action'      => 'COMPLETION_REJECTED_BY_AI',
                'entity_type' => Complaint::class,
                'entity_id'   => $complaint->id,
                'before_json' => ['status' => 'WAITING_VERIFICATION'],
                'after_json'  => ['status' => 'REVISION_REQUIRED', 'reason' => $reason],
                'ip'          => request()->ip(),
            ]);

            $workerId = $complaint->latestDisposition?->assigned_to;
            if ($workerId) {
                Notification::create([
                    'user_id'   => $workerId,
                    'type'      => 'TASK_REVISION_REQUIRED',
                    'title'     => 'Perbaikan Perlu Diulang',
                    'body'      => "Laporan #{$complaint->public_code}: {$reason}",
                    'data_json' => ['complaint_id' => $complaint->id],
                ]);
            }
        });
    }
}
