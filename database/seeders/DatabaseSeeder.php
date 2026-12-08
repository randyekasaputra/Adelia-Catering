<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\MenuCategory;
use App\Models\WsmWeightConfiguration;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Administrator Resmi
        User::where('email', 'admin@admin.com')->delete();
        User::updateOrCreate(
            ['username' => 'admin.adelia.my.id'],
            [
                'name'     => 'Administrator Adelia',
                'email'    => 'admin@adelia.my.id',
                'password' => Hash::make('cateringterbaik'),
            ]
        );

        // 2. Master Kategori Katalog Bertingkat (Parent-Child)
        $makanan = MenuCategory::firstOrCreate(
            ['slug' => 'makanan-utama'],
            ['name' => 'Makanan Utama', 'service_type' => 'makanan_utama', 'sort_order' => 1, 'is_active' => true]
        );
        $snack = MenuCategory::firstOrCreate(
            ['slug' => 'snack-jajanan'],
            ['name' => 'Snack & Jajanan', 'service_type' => 'snack', 'sort_order' => 2, 'is_active' => true]
        );

        $subMakanan = [
            ['slug' => 'nasi-box-menu-lunch', 'name' => 'Nasi Box / Menu Lunch', 'order' => 1],
            ['slug' => 'berkat', 'name' => 'Berkat', 'order' => 2],
            ['slug' => 'paket-tradisional-acara', 'name' => 'Paket Tradisional/Acara (Mapati/Mitoni)', 'order' => 3],
            ['slug' => 'tumpeng', 'name' => 'Tumpeng', 'order' => 4],
        ];
        foreach ($subMakanan as $sub) {
            MenuCategory::firstOrCreate(
                ['slug' => $sub['slug']],
                ['parent_id' => $makanan->id, 'name' => $sub['name'], 'service_type' => 'makanan_utama', 'sort_order' => $sub['order'], 'is_active' => true]
            );
        }

        $subSnack = [
            ['slug' => 'roti', 'name' => 'Roti', 'order' => 1],
            ['slug' => 'donat', 'name' => 'Donat', 'order' => 2],
            ['slug' => 'pastry', 'name' => 'Pastry', 'order' => 3],
            ['slug' => 'cake-dan-bolu', 'name' => 'Cake dan Bolu', 'order' => 4],
            ['slug' => 'kue-basah', 'name' => 'Kue Basah', 'order' => 5],
            ['slug' => 'gorengan', 'name' => 'Gorengan', 'order' => 6],
            ['slug' => 'jajanan-gurih', 'name' => 'Jajanan Gurih', 'order' => 7],
            ['slug' => 'snack-lainnya', 'name' => 'Lainnya', 'order' => 8],
        ];
        foreach ($subSnack as $sub) {
            MenuCategory::firstOrCreate(
                ['slug' => $sub['slug']],
                ['parent_id' => $snack->id, 'name' => $sub['name'], 'service_type' => 'snack', 'sort_order' => $sub['order'], 'is_active' => true]
            );
        }

        // 3. Konfigurasi Awal WSM (Status Draft Sementara, Bukan Ketetapan Final)
        foreach (['snack', 'nasi_box'] as $svc) {
            WsmWeightConfiguration::firstOrCreate(
                ['version_code' => "DRAFT-V1-{$svc}"],
                [
                    'name'              => "Parameter Awal (Draft) - " . ($svc === 'snack' ? 'Snack' : 'Nasi Box'),
                    'service_type'      => $svc,
                    'alpha_volume'      => 0.60,
                    'beta_frequency'    => 0.40,
                    'w1_popularity'     => 0.55,
                    'w2_profit'         => 0.45,
                    'status'            => 'draft',
                    'is_final_research' => false,
                    'notes'             => 'Parameter awal sementara sebelum validasi final penelitian.',
                ]
            );
        }

        // 4. Data DEMO hanya dijalankan secara eksplisit di non-production (tidak pernah otomatis di production)
        // Untuk menjalankan demo seeder secara manual di development: php artisan db:seed --class=DemoSeeder
    }
}
