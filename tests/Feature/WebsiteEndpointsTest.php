<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_load_successfully(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/menu')->assertStatus(200);
        $this->get('/packages')->assertStatus(200);
    }

    public function test_menu_catalog_search_filter_and_dynamic_count(): void
    {
        $catSnack = MenuCategory::create(['name' => 'Roti', 'slug' => 'roti', 'service_type' => 'snack', 'is_active' => true]);

        Menu::create(['name' => 'TEST Roti Coklat', 'price' => 3500, 'category' => 'snack', 'menu_category_id' => $catSnack->id, 'component_type' => 'snack', 'is_active' => true]);
        Menu::create(['name' => 'TEST Ayam Bakar', 'price' => 15000, 'category' => 'makanan', 'component_type' => 'lauk_utama', 'is_active' => true]);

        $res = $this->get('/menu?search=Roti&category=snack');
        $res->assertStatus(200);
        $res->assertSee('TEST Roti Coklat');
        $res->assertDontSee('TEST Ayam Bakar');
    }

    public function test_admin_routes_require_authentication(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/weights')->assertRedirect('/admin/login');
        $this->get('/admin/historical-sales')->assertRedirect('/admin/login');
    }

    public function test_verify_payment_rejects_mismatched_midtrans_order_id(): void
    {
        $order = \App\Models\Order::create([
            'customer_name'  => 'Budi Santoso',
            'customer_wa'    => '081234567890',
            'event_date'     => now()->addDays(5),
            'address'        => 'Jl. Kartini No. 1 Jepara',
            'payment_scheme' => 'DP 30%',
            'total_amount'   => 100000,
            'dp_amount'      => 30000,
            'status'         => 'pending',
        ]);

        $res = $this->postJson('/checkout/verify-payment', [
            'order_id'          => $order->id,
            'midtrans_order_id' => 'ORD-999999-1700000000',
        ]);

        $res->assertStatus(403)
            ->assertJson(['success' => false, 'message' => 'Midtrans order ID mismatch']);

        $this->assertEquals('pending', $order->fresh()->status);
    }

    public function test_chatbot_endpoint_responds_properly(): void
    {
        $res = $this->postJson('/api/chatbot', ['message' => 'halo']);
        $res->assertStatus(200)->assertJsonStructure(['reply']);
    }

    public function test_optimize_snack_endpoint_supports_smckp_standard_mode(): void
    {
        $catRoti = MenuCategory::create(['name' => 'Roti', 'slug' => 'roti', 'service_type' => 'snack', 'is_active' => true]);
        $catDonat = MenuCategory::create(['name' => 'Donat', 'slug' => 'donat', 'service_type' => 'snack', 'is_active' => true]);

        Menu::create(['name' => 'TEST Roti Keju', 'price' => 4000, 'hpp' => 2500, 'category' => 'snack', 'menu_category_id' => $catRoti->id, 'component_type' => 'snack', 'utility_score' => 80, 'is_active' => true]);
        Menu::create(['name' => 'TEST Roti Coklat', 'price' => 4500, 'hpp' => 2600, 'category' => 'snack', 'menu_category_id' => $catRoti->id, 'component_type' => 'snack', 'utility_score' => 90, 'is_active' => true]);
        Menu::create(['name' => 'TEST Donat Gula', 'price' => 3500, 'hpp' => 2000, 'category' => 'snack', 'menu_category_id' => $catDonat->id, 'component_type' => 'snack', 'utility_score' => 75, 'is_active' => true]);

        $res = $this->postJson('/api/packages/optimize-snack', [
            'budget' => 10000,
            'portions' => 10,
            'mode' => 'smckp_standard',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'snack_model' => 'smckp_standard',
                'total_price' => 8000,
                'total_pcs' => 2,
                'unique_items_count' => 2,
            ]);
    }

    public function test_admin_login_is_secured_and_accepts_official_username(): void
    {
        \App\Models\User::create([
            'name'     => 'Administrator Adelia',
            'username' => 'admin.adelia.my.id',
            'email'    => 'admin@adelia.my.id',
            'password' => \Illuminate\Support\Facades\Hash::make('cateringterbaik'),
        ]);

        // Halaman login tidak boleh berisi kredensial pre-filled
        $page = $this->get('/admin/login');
        $page->assertStatus(200);
        $page->assertDontSee('admin@admin.com');
        $page->assertDontSee('value="password"', false);

        // Password salah ditolak
        $bad = $this->post('/admin/login', [
            'username' => 'admin.adelia.my.id',
            'password' => 'salah123',
        ]);
        $bad->assertSessionHasErrors('username');
        $this->assertGuest();

        // Login valid berhasil
        $ok = $this->post('/admin/login', [
            'username' => 'admin.adelia.my.id',
            'password' => 'cateringterbaik',
        ]);
        $ok->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
    }

    public function test_chatbot_supports_snack_box_smckp_and_excludes_inactive_menus(): void
    {
        $catRoti = MenuCategory::create(['name' => 'Roti', 'slug' => 'roti', 'service_type' => 'snack', 'is_active' => true]);
        Menu::create(['name' => 'TEST Roti Aktif', 'price' => 4000, 'hpp' => 2500, 'category' => 'snack', 'menu_category_id' => $catRoti->id, 'component_type' => 'snack', 'utility_score' => 85, 'is_active' => true]);
        Menu::create(['name' => 'TEST Menu Nonaktif', 'price' => 3000, 'hpp' => 1500, 'category' => 'snack', 'menu_category_id' => $catRoti->id, 'component_type' => 'snack', 'utility_score' => 99, 'is_active' => false]);

        $snackRes = $this->postJson('/api/chatbot', ['message' => 'snack box 12k']);
        $snackRes->assertStatus(200);
        $this->assertStringContainsString('TEST Roti Aktif', $snackRes->json('reply'));
        $this->assertStringNotContainsString('TEST Menu Nonaktif', $snackRes->json('reply'));

        $listRes = $this->postJson('/api/chatbot', ['message' => 'daftar menu']);
        $listRes->assertStatus(200);
        $this->assertStringContainsString('TEST Roti Aktif', $listRes->json('reply'));
        $this->assertStringNotContainsString('TEST Menu Nonaktif', $listRes->json('reply'));

        // Pastikan angka porsi ("paket untuk 50 orang") tidak dianggap sebagai budget Rp 50.000
        $portionRes = $this->postJson('/api/chatbot', ['message' => 'paket untuk 50 orang']);
        $portionRes->assertStatus(200);
        $this->assertStringNotContainsString('50.000', $portionRes->json('reply'));
    }
}
