<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuCategory;
use Illuminate\Database\Seeder;

class MenuCategorySeeder extends Seeder
{
    public function run(): void
    {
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

        $catMap = [];
        foreach ($subMakanan as $sub) {
            $catMap[$sub['slug']] = MenuCategory::firstOrCreate(
                ['slug' => $sub['slug']],
                ['parent_id' => $makanan->id, 'name' => $sub['name'], 'service_type' => 'makanan_utama', 'sort_order' => $sub['order'], 'is_active' => true]
            )->id;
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
            $catMap[$sub['slug']] = MenuCategory::firstOrCreate(
                ['slug' => $sub['slug']],
                ['parent_id' => $snack->id, 'name' => $sub['name'], 'service_type' => 'snack', 'sort_order' => $sub['order'], 'is_active' => true]
            )->id;
        }

        // Petakan menu yang sudah ada (jika menu_category_id masih kosong) berdasarkan kata kunci nama menu
        Menu::whereNull('menu_category_id')->chunkById(100, function ($menus) use ($catMap) {
            foreach ($menus as $menu) {
                $name = strtolower($menu->name);
                $catId = null;

                if ($menu->category === 'snack' || $menu->component_type === 'snack') {
                    if (str_contains($name, 'roti') || str_contains($name, 'bread') || str_contains($name, 'bun')) {
                        $catId = $catMap['roti'];
                    } elseif (str_contains($name, 'donat') || str_contains($name, 'donut')) {
                        $catId = $catMap['donat'];
                    } elseif (str_contains($name, 'pastry') || str_contains($name, 'croissant') || str_contains($name, 'pie') || str_contains($name, 'sus') || str_contains($name, 'puff')) {
                        $catId = $catMap['pastry'];
                    } elseif (str_contains($name, 'cake') || str_contains($name, 'bolu') || str_contains($name, 'brownies') || str_contains($name, 'tart') || str_contains($name, 'kue lapis')) {
                        $catId = $catMap['cake-dan-bolu'];
                    } elseif (str_contains($name, 'goreng') || str_contains($name, 'risoles') || str_contains($name, 'pastel') || str_contains($name, 'bakwan') || str_contains($name, 'tahu') || str_contains($name, 'lumpia') || str_contains($name, 'sosis solo')) {
                        $catId = $catMap['gorengan'];
                    } elseif (str_contains($name, 'lemper') || str_contains($name, 'arem') || str_contains($name, 'martabak') || str_contains($name, 'kroket')) {
                        $catId = $catMap['jajanan-gurih'];
                    } elseif (str_contains($name, 'klepon') || str_contains($name, 'onde') || str_contains($name, 'nagasari') || str_contains($name, 'dadar') || str_contains($name, 'kue') || str_contains($name, 'pudding') || str_contains($name, 'puding')) {
                        $catId = $catMap['kue-basah'];
                    } else {
                        $catId = $catMap['snack-lainnya'];
                    }
                } else {
                    if (str_contains($name, 'tumpeng')) {
                        $catId = $catMap['tumpeng'];
                    } elseif (str_contains($name, 'berkat')) {
                        $catId = $catMap['berkat'];
                    } elseif (str_contains($name, 'mapati') || str_contains($name, 'mitoni') || str_contains($name, 'kenduri')) {
                        $catId = $catMap['paket-tradisional-acara'];
                    } else {
                        $catId = $catMap['nasi-box-menu-lunch'];
                    }
                }

                if ($catId) {
                    $menu->update(['menu_category_id' => $catId]);
                }
            }
        });
    }
}
