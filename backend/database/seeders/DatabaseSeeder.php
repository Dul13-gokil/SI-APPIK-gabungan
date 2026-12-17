<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Department;
use App\Models\Category;
use App\Models\Region;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Initial Regions: 15 Kecamatan di Kabupaten Kolaka Utara (Sulawesi Tenggara)
        $districtsKolakaUtara = [
            ['district' => 'Kecamatan Lasusua', 'village' => 'Kelurahan Lasusua', 'latitude' => -3.2428, 'longitude' => 120.9028],
            ['district' => 'Kecamatan Kodeoha', 'village' => 'Desa Lametuna', 'latitude' => -3.3250, 'longitude' => 120.9350],
            ['district' => 'Kecamatan Tiwu', 'village' => 'Desa Tiwu', 'latitude' => -3.3600, 'longitude' => 120.9400],
            ['district' => 'Kecamatan Ngapa', 'village' => 'Desa Lawolatu', 'latitude' => -3.1500, 'longitude' => 120.9100],
            ['district' => 'Kecamatan Watunohu', 'village' => 'Desa Watunohu', 'latitude' => -3.1900, 'longitude' => 120.9000],
            ['district' => 'Kecamatan Pakue', 'village' => 'Desa Olo-Oloho', 'latitude' => -3.0500, 'longitude' => 120.9800],
            ['district' => 'Kecamatan Pakue Tengah', 'village' => 'Desa Pasampang', 'latitude' => -3.0100, 'longitude' => 121.0100],
            ['district' => 'Kecamatan Pakue Utara', 'village' => 'Desa Pakue', 'latitude' => -2.9600, 'longitude' => 121.0500],
            ['district' => 'Kecamatan Batu Putih', 'village' => 'Desa Batu Putih', 'latitude' => -2.8900, 'longitude' => 121.0800],
            ['district' => 'Kecamatan Porehu', 'village' => 'Desa Porehu', 'latitude' => -3.0200, 'longitude' => 121.1600],
            ['district' => 'Kecamatan Tolala', 'village' => 'Desa Tolala', 'latitude' => -2.8500, 'longitude' => 121.1200],
            ['district' => 'Kecamatan Ranteangin', 'village' => 'Desa Ranteangin', 'latitude' => -3.4500, 'longitude' => 120.9700],
            ['district' => 'Kecamatan Wawo', 'village' => 'Desa Wawo', 'latitude' => -3.5200, 'longitude' => 121.0200],
            ['district' => 'Kecamatan Lambai', 'village' => 'Desa Lambai', 'latitude' => -3.4100, 'longitude' => 120.9600],
            ['district' => 'Kecamatan Katoi', 'village' => 'Desa Katoi', 'latitude' => -3.3900, 'longitude' => 120.9500],
        ];

        $firstRegion = null;
        foreach ($districtsKolakaUtara as $d) {
            $r = Region::firstOrCreate(['district' => $d['district'], 'village' => $d['village']], [
                'province'  => 'Sulawesi Tenggara',
                'regency'   => 'Kabupaten Kolaka Utara',
                'district'  => $d['district'],
                'village'   => $d['village'],
                'latitude'  => $d['latitude'],
                'longitude' => $d['longitude'],
            ]);
            if (!$firstRegion) $firstRegion = $r;
        }
        $region = $firstRegion;

        // 2. Master Department (Hanya Dinas PUPR)
        $deptPupr = Department::updateOrCreate(['code' => 'PUPR'], [
            'name' => 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)',
            'code' => 'PUPR',
            'description' => 'Penanganan jalan, jembatan, penerangan jalan umum, dan fasilitas umum.',
        ]);

        // 3. Master Categories with Default Severity & AI Label (Seluruhnya di bawah naungan Dinas PUPR)
        Category::updateOrCreate(['id' => 1], [
            'id' => 1,
            'name' => 'Jalan & Jembatan',
            'department_id' => $deptPupr->id,
            'severity_default' => 4,
            'ai_label' => 'pothole',
            'sla_hours' => 48,
        ]);

        Category::updateOrCreate(['id' => 2], [
            'id' => 2,
            'name' => 'Penerangan Jalan Umum (PJU)',
            'department_id' => $deptPupr->id,
            'severity_default' => 2,
            'ai_label' => 'street_light_damaged',
            'sla_hours' => 72,
        ]);

        Category::updateOrCreate(['id' => 3], [
            'id' => 3,
            'name' => 'Fasilitas Umum',
            'department_id' => $deptPupr->id,
            'severity_default' => 3,
            'ai_label' => 'sidewalk_damaged',
            'sla_hours' => 72,
        ]);

        // 5. System Settings (SAP Section 32)
        SystemSetting::updateOrCreate(['key' => 'duplicate_radius_m'], [
            'key' => 'duplicate_radius_m',
            'value' => '100',
            'type' => 'integer',
            'description' => 'Radius pencarian duplikasi laporan dalam meter',
        ]);

        SystemSetting::updateOrCreate(['key' => 'upload_max_mb'], [
            'key' => 'upload_max_mb',
            'value' => '10',
            'type' => 'integer',
            'description' => 'Batas maksimal ukuran upload foto dalam MB',
        ]);

        SystemSetting::updateOrCreate(['key' => 'priority_weights'], [
            'key' => 'priority_weights',
            'value' => json_encode([
                'severity_weight' => 0.35,
                'support_weight' => 0.20,
                'location_weight' => 0.20,
                'age_weight' => 0.15,
                'duplicate_weight' => 0.10,
            ]),
            'type' => 'json',
            'description' => 'Bobot kalkulasi skor prioritas',
        ]);

        // 6. Akun Super Admin pertama. firstOrCreate supaya db:seed ulang tidak
        // menimpa sandi yang sudah diganti pemiliknya.
        User::firstOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => 'SUPERADMIN',
                'is_active' => true,
                'email_verified_at' => now(),
                'must_change_password' => false,
            ],
        );
    }
}
