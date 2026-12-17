<?php

namespace App\Domain\Complaints\Services;

use App\Models\Complaint;

/**
 * Layanan kalkulasi estimasi teknis kebutuhan material perbaikan jalan (Dinas PUPR).
 * Menghitung estimasi luas kerusakan (m2) dan kebutuhan tonase aspal berdasarkan
 * dimensi teknis, tipe kerusakan (point vs segment), dan tingkat keparahan (severity).
 *
 * Mengacu pada standar teknis pemeliharaan jalan Direktorat Jenderal Bina Marga:
 * - Massa jenis aspal padat (hotmix / coldmix) rata-rata: 2.300 kg/m3 (2.3 ton/m3)
 * - Ketebalan rata-rata lapis aus penambalan (patching): 0.05 m (5 cm)
 */
class MaterialEstimationService
{
    public const ASPHALT_DENSITY_TON_PER_M3 = 2.30;
    public const DEFAULT_PATCH_THICKNESS_M = 0.05; // 5 cm
    public const COLD_MIX_SACK_KG = 25; // Standar karung kemasan aspal dingin

    /**
     * Hitung perkiraan luas kerusakan dan kebutuhan material untuk satu aduan.
     *
     * @return array<string, mixed>
     */
    public function estimate(Complaint $complaint): array
    {
        $damageType = strtolower((string) ($complaint->damage_type ?? 'minor'));
        $severity = (int) ($complaint->severity_level ?: ($complaint->category?->severity_default ?: 3));
        $severity = max(1, min(5, $severity));

        if ($damageType === 'major' || $complaint->end_latitude !== null) {
            return $this->estimateSegmentDamage($complaint, $severity);
        }

        return $this->estimatePointDamage($complaint, $severity);
    }

    /**
     * Kalkulasi untuk kerusakan titik (lubang/retak setempat).
     */
    protected function estimatePointDamage(Complaint $complaint, int $severity): array
    {
        // Luas area lubang berdasarkan tingkat keparahan (m2)
        $areaSqm = match ($severity) {
            1 => 0.35,
            2 => 0.65,
            3 => 1.20,
            4 => 2.00,
            5 => 3.50,
            default => 1.00,
        };

        $volumeM3 = $areaSqm * self::DEFAULT_PATCH_THICKNESS_M;
        $tons = round($volumeM3 * self::ASPHALT_DENSITY_TON_PER_M3, 3);
        $kg = (int) round($tons * 1000);
        $sacks = (int) ceil($kg / self::COLD_MIX_SACK_KG);

        $materialType = ($severity >= 4)
            ? 'Hot Mix AC-WC (Asphalt Concrete Wearing Course)'
            : 'Cold Mix Patching Asphalt (Aspal Dingin Cepat Siap Pakai)';

        $handlingMethod = match ($severity) {
            1, 2 => 'Penambalan Ringan (Patching Manual Sederhana)',
            3 => 'Penambalan Standar (Cutting Tepian + Tack Coat + Pemadatan Stamper)',
            4, 5 => 'Rekonstruksi Lubang Parah (Galian Lapis Pondasi + Pemadatan Baby Roller)',
            default => 'Penambalan Standar',
        };

        return [
            'type' => 'point',
            'damage_type_label' => 'Kerusakan Titik (Minor)',
            'severity_level' => $severity,
            'estimated_area_sqm' => round($areaSqm, 2),
            'thickness_cm' => (int) round(self::DEFAULT_PATCH_THICKNESS_M * 100),
            'asphalt_volume_m3' => round($volumeM3, 3),
            'asphalt_tons' => $tons,
            'asphalt_kg' => $kg,
            'cold_mix_sacks' => $sacks,
            'recommended_material' => $materialType,
            'handling_method' => $handlingMethod,
            'urgency' => ($severity >= 4) ? 'Darurat (SPK 24 Jam)' : 'Reguler (SLA 72 Jam)',
            'formatted_summary' => "±{$kg} kg aspal ({$sacks} karung cold-mix) untuk luas ±" . round($areaSqm, 1) . " m²",
        ];
    }

    /**
     * Kalkulasi untuk kerusakan ruas jalan panjang (major).
     */
    protected function estimateSegmentDamage(Complaint $complaint, int $severity): array
    {
        $lengthMeters = $this->parseRoadLengthMeters((string) ($complaint->road_length ?? ''));
        if ($lengthMeters <= 0) {
            $lengthMeters = 500; // Nilai default ruas panjang jika belum diisi spesifik
        }

        // Lebar efektif lajur yang terdampak kerusakan (meter)
        $effectiveWidthM = match ($severity) {
            1 => 0.60,
            2 => 1.00,
            3 => 1.50,
            4 => 2.20,
            5 => 3.00,
            default => 1.50,
        };

        // Faktor diskontinuitas: tidak 100% ruas rusak seragam (berkisar 30% - 70%)
        $patchCoverageFactor = match ($severity) {
            1, 2 => 0.25,
            3 => 0.40,
            4 => 0.60,
            5 => 0.85,
            default => 0.40,
        };

        $totalAreaSqm = $lengthMeters * $effectiveWidthM * $patchCoverageFactor;
        $volumeM3 = $totalAreaSqm * self::DEFAULT_PATCH_THICKNESS_M;
        $tons = round($volumeM3 * self::ASPHALT_DENSITY_TON_PER_M3, 2);
        $kg = (int) round($tons * 1000);
        $sacks = (int) ceil($kg / self::COLD_MIX_SACK_KG);

        $materialType = ($tons > 1.5)
            ? 'Hot Mix Asphalt (AC-BC / AC-WC) dengan Mesin Finisher / Tandem Roller'
            : 'Cold Mix Patching Asphalt & Agregat Lapis Pondasi (LPA)';

        $handlingMethod = ($tons > 3.0)
            ? 'Overlay / Pengaspalan Ulang Ruas Panjang (Dinas Bina Marga PUPR)'
            : 'Penambalan Berkala Sepanjang Ruas (Spot Patching)';

        return [
            'type' => 'segment',
            'damage_type_label' => 'Kerusakan Ruas Panjang (Major)',
            'severity_level' => $severity,
            'road_length_meters' => $lengthMeters,
            'effective_width_m' => $effectiveWidthM,
            'estimated_area_sqm' => round($totalAreaSqm, 1),
            'thickness_cm' => (int) round(self::DEFAULT_PATCH_THICKNESS_M * 100),
            'asphalt_volume_m3' => round($volumeM3, 2),
            'asphalt_tons' => $tons,
            'asphalt_kg' => $kg,
            'cold_mix_sacks' => $sacks,
            'recommended_material' => $materialType,
            'handling_method' => $handlingMethod,
            'urgency' => ($severity >= 4) ? 'Prioritas Tinggi (Musrenbang/Tanggap Darurat)' : 'Pemeliharaan Rutin',
            'formatted_summary' => "±{$tons} ton aspal untuk ruas {$lengthMeters} m (luas efektif ±" . round($totalAreaSqm) . " m²)",
        ];
    }

    /**
     * Parsing teks panjang jalan misal "500 Meter", "1.2 km", "750 m" menjadi angka meter.
     */
    public function parseRoadLengthMeters(string $raw): int
    {
        $clean = strtolower(trim($raw));
        if (empty($clean)) {
            return 0;
        }

        if (str_contains($clean, 'km')) {
            $num = (float) filter_var($clean, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            return (int) round($num * 1000);
        }

        return (int) filter_var($clean, FILTER_SANITIZE_NUMBER_INT);
    }
}
