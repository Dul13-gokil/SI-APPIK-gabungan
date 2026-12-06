<?php

namespace App\Domain\Complaints\Services;

use App\Domain\Complaints\Exceptions\PhotoRadiusException;
use App\Models\Complaint;
use App\Models\SystemSetting;

/**
 * Aturan radius pengambilan foto bukti pengerjaan (keputusan rapat).
 * Foto wajib diambil di sekitar titik aduan, bukan di lokasi lain.
 * Satu sumber aturan untuk portal web dan API mobile.
 */
class PhotoRadiusGuard
{
    /**
     * Radius default 50 meter untuk kerusakan titik (ringan/minor).
     * Ruas panjang (major) memakai skema verifikasi koridor/segmen terpisah.
     */
    public const DEFAULT_POINT_RADIUS_M = 50;

    /**
     * @throws PhotoRadiusException
     */
    public function assertWithinRadius(Complaint $complaint, ?float $lat, ?float $lon): void
    {
        // Berlaku untuk kerusakan titik (ringan/minor); ruas panjang (major) tidak dibatasi 1 titik 50m.
        if (strtolower((string) ($complaint->damage_type ?? 'minor')) === 'major') {
            return;
        }

        // Aduan tanpa koordinat tidak dapat diperiksa; jangan blokir pekerjaan.
        if ($complaint->latitude === null || $complaint->longitude === null) {
            return;
        }

        if ($lat === null || $lon === null) {
            if (SystemSetting::get('photo_radius_require_location', false)) {
                throw PhotoRadiusException::locationMissing();
            }

            return;
        }

        $radius = max(self::DEFAULT_POINT_RADIUS_M, (int) ($complaint->radius_m ?: self::DEFAULT_POINT_RADIUS_M));
        $distance = $this->distanceMeters((float) $complaint->latitude, (float) $complaint->longitude, $lat, $lon);

        if ($distance > $radius) {
            throw PhotoRadiusException::outside($distance, $radius);
        }
    }

    public function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
