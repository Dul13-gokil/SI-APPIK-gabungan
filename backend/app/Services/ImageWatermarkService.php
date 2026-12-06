<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class ImageWatermarkService
{
    /**
     * Tempelkan watermark resmi (SI-APPIK Kabupaten, Kode Aduan, Timestamp WITA, Koordinat GPS)
     * pada foto bukti pengerjaan lapangan menggunakan ekstensi PHP GD.
     */
    public function applyFieldWatermark(
        string $absolutePath,
        string $publicCode,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $officerName = null
    ): bool {
        if (!extension_loaded('gd') || !is_file($absolutePath) || !is_readable($absolutePath)) {
            return false;
        }

        // GD tanpa dukungan JPEG (imagejpeg tidak ada) membuat watermark gagal tanpa
        // jejak. Catat sekali sebagai error agar tidak lolos diam-diam.
        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg')) {
            Log::error('GD terpasang tanpa dukungan JPEG: watermark tanggal/koordinat tidak dapat diterapkan.');

            return false;
        }

        try {
            $info = @getimagesize($absolutePath);
            if (!$info || empty($info[0]) || empty($info[1])) {
                return false;
            }

            [$width, $height, $type] = $info;

            $image = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($absolutePath),
                IMAGETYPE_PNG  => @imagecreatefrompng($absolutePath),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absolutePath) : false,
                default        => false,
            };

            if (!$image) {
                return false;
            }

            // Perbaiki orientasi EXIF foto dari kamera HP sebelum membakar watermark agar tidak miring 90 derajat
            if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($absolutePath);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if ($orientation === 3) {
                    $rotated = @imagerotate($image, 180, 0);
                    if ($rotated) { imagedestroy($image); $image = $rotated; }
                } elseif ($orientation === 6) {
                    $rotated = @imagerotate($image, -90, 0);
                    if ($rotated) { imagedestroy($image); $image = $rotated; }
                } elseif ($orientation === 8) {
                    $rotated = @imagerotate($image, 90, 0);
                    if ($rotated) { imagedestroy($image); $image = $rotated; }
                }
            }

            $width = imagesx($image);
            $height = imagesy($image);

            $code = str_starts_with($publicCode, '#') ? $publicCode : "#{$publicCode}";
            $timestamp = now('Asia/Makassar')->format('d/m/Y H:i') . ' WITA';
            $gpsText = ($latitude !== null && $longitude !== null)
                ? sprintf('GPS: %.5f, %.5f', $latitude, $longitude)
                : 'Kabupaten Kolaka Utara';

            $line1 = "SI-APPIK KOLAKA UTARA  |  {$code}  |  {$timestamp}";
            $line2 = $officerName ? "{$gpsText}  |  Personil: {$officerName}" : $gpsText;

            $barHeight = max(84, (int) round($height * 0.115));
            $barHeight = min($barHeight, max(160, (int) round($height * 0.16)));

            imagealphablending($image, true);
            $bgOverlay = imagecolorallocatealpha($image, 15, 23, 42, 22); // #0F172A ~83% opacity
            $accentBar = imagecolorallocate($image, 37, 99, 235);        // #2563EB
            $white     = imagecolorallocate($image, 255, 255, 255);
            $muted     = imagecolorallocate($image, 226, 232, 240);      // #E2E8F0

            $yStart = max(0, $height - $barHeight);
            imagefilledrectangle($image, 0, $yStart, $width, $height, $bgOverlay);
            $accentH = max(4, (int) round($barHeight * 0.05));
            imagefilledrectangle($image, 0, $yStart, $width, $yStart + $accentH, $accentBar);

            $padX = max(16, (int) round($width * 0.025));

            // Gunakan font TrueType besar & tajam agar jam dan titik GPS sangat jelas terbaca
            $ttfBold = collect([
                'C:/Windows/Fonts/segoeuib.ttf',
                'C:/Windows/Fonts/arialbd.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            ])->first(fn ($f) => is_file($f));

            $ttfReg = collect([
                'C:/Windows/Fonts/segoeui.ttf',
                'C:/Windows/Fonts/arial.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            ])->first(fn ($f) => is_file($f)) ?: $ttfBold;

            if ($ttfBold && function_exists('imagettftext')) {
                $size1 = max(16, (int) round($width * 0.024));
                $size2 = max(14, (int) round($width * 0.020));
                // Pastikan baris 1 muat di dalam lebar gambar
                $box1 = @imagettfbbox($size1, 0, $ttfBold, $line1);
                if ($box1 && ($box1[2] - $box1[0]) > ($width - $padX * 2)) {
                    $scale = ($width - $padX * 2) / max(1, ($box1[2] - $box1[0]));
                    $size1 = max(12, (int) floor($size1 * $scale));
                    $size2 = max(11, (int) floor($size2 * $scale));
                }
                $y1 = $yStart + (int) round($barHeight * 0.44);
                $y2 = $yStart + (int) round($barHeight * 0.80);
                @imagettftext($image, $size1, 0, $padX, $y1, $white, $ttfBold, $line1);
                @imagettftext($image, $size2, 0, $padX, $y2, $muted, $ttfReg, $line2);
            } else {
                $font1 = $width >= 720 ? 5 : 4;
                $font2 = $width >= 720 ? 4 : 3;
                $y1    = $yStart + (int) round($barHeight * 0.24);
                $y2    = $yStart + (int) round($barHeight * 0.60);
                imagestring($image, $font1, $padX, $y1, $line1, $white);
                imagestring($image, $font2, $padX, $y2, $line2, $muted);
            }

            $saved = match ($type) {
                IMAGETYPE_JPEG => @imagejpeg($image, $absolutePath, 88),
                IMAGETYPE_PNG  => @imagepng($image, $absolutePath, 6),
                IMAGETYPE_WEBP => function_exists('imagewebp') ? @imagewebp($image, $absolutePath, 86) : false,
                default        => false,
            };

            imagedestroy($image);

            return (bool) $saved;
        } catch (\Throwable $e) {
            Log::warning('Gagal menerapkan watermark foto lapangan: ' . $e->getMessage());
            return false;
        }
    }
}
