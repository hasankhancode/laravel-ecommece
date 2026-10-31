<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        $admin = Admin::factory()->create([
            'name' => 'API Admin',
            'email' => 'api@example.com',
            'password' => 'password123',
        ]);

        $admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        return $admin;
    }

    public function test_an_admin_can_sign_in_and_receive_a_device_token(): void
    {
        $this->admin();

        $this->postJson('/api/v1/admin/login', [
            'email' => 'api@example.com',
            'password' => 'password123',
            'device_name' => 'test',
        ])
            ->assertOk()
            ->assertJsonPath('data.admin.email', 'api@example.com')
            ->assertJsonStructure(['data' => ['token', 'admin' => ['id', 'name', 'roles', 'permissions']]]);
    }

    public function test_the_api_rejects_an_unauthenticated_request(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
    }

    public function test_the_dashboard_returns_its_cards_and_states(): void
    {
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['cards', 'states', 'success_rate', 'recent_orders'],
            ]);
    }

    public function test_an_order_status_change_is_recorded(): void
    {
        Sanctum::actingAs($this->admin());
        $order = Order::factory()->create(['status' => Order::STATUS_NEW]);

        $this->patchJson("/api/v1/admin/orders/{$order->id}/status", [
            'status' => Order::STATUS_DELIVERED,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_DELIVERED);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_NEW,
            'to_status' => Order::STATUS_DELIVERED,
        ]);
    }

    public function test_a_product_can_be_quickly_unpublished_from_the_app(): void
    {
        Sanctum::actingAs($this->admin());
        $product = Product::factory()->create(['published' => true, 'in_stock' => true]);

        $this->patchJson("/api/v1/admin/products/{$product->id}", [
            'published' => false,
            'in_stock' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.published', false)
            ->assertJsonPath('data.in_stock', false);
    }

    public function test_the_customer_list_includes_their_trade(): void
    {
        Sanctum::actingAs($this->admin());
        $customer = Customer::factory()->create(['name' => 'Rakib Hasan']);

        $this->getJson('/api/v1/admin/customers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Rakib Hasan')
            ->assertJsonPath('data.0.orders_count', 0);
    }

    public function test_an_order_can_be_created_from_the_app(): void
    {
        Sanctum::actingAs($this->admin());
        $product = Product::factory()->create([
            'name' => 'Copper Cup',
            'original_price' => 500,
            'discount_type' => Product::DISCOUNT_NONE,
        ]);

        $this->postJson('/api/v1/admin/orders', [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Mirpur',
            'status' => Order::STATUS_NEW,
            'discount_type' => Order::DISCOUNT_NONE,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.total', 1000);

        $this->assertDatabaseHas('orders', ['name' => 'Rina Akter', 'subtotal' => 1000.00]);
    }

    public function test_a_staff_account_can_be_created_from_the_app(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/v1/admin/staff', [
            'name' => 'New Staff',
            'email' => 'staff@example.com',
            'position' => 'Packer',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [],
        ])
            ->assertOk()
            ->assertJsonPath('data.email', 'staff@example.com');

        $this->assertDatabaseHas('admins', ['email' => 'staff@example.com']);
    }

    public function test_couriers_are_listed_for_the_app(): void
    {
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/v1/admin/couriers')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_category_levels_are_labelled_for_the_app(): void
    {
        Sanctum::actingAs($this->admin());

        $root = Category::factory()->create(['name' => 'Gadgets']);
        $child = Category::factory()->create(['name' => 'Lighter', 'parent_id' => $root->id]);
        Category::factory()->create(['name' => 'Cigrate', 'parent_id' => $child->id]);

        $this->getJson('/api/v1/admin/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Gadgets')
            ->assertJsonPath('data.0.level_label', 'Category')
            ->assertJsonPath('data.1.name', 'Lighter')
            ->assertJsonPath('data.1.level_label', 'Sub category')
            ->assertJsonPath('data.2.name', 'Cigrate')
            ->assertJsonPath('data.2.level_label', 'Sub sub category');
    }

    public function test_branding_is_public_for_the_login_screen(): void
    {
        $this->getJson('/api/v1/branding')
            ->assertOk()
            ->assertJsonStructure(['data' => ['site_name', 'logo_url', 'favicon_url']]);
    }

    public function test_a_tracking_integration_can_be_managed_from_the_app(): void
    {
        Sanctum::actingAs($this->admin());

        $created = $this->postJson('/api/v1/admin/tracking-integrations', [
            'platform' => 'facebook',
            'name' => 'Main pixel',
            'identifier' => '123456789',
            'access_token' => 'secret-token',
            'server_side' => true,
            'active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Main pixel')
            ->assertJsonPath('data.has_token', true)
            ->json('data');

        $this->putJson("/api/v1/admin/tracking-integrations/{$created['id']}", [
            'platform' => 'facebook',
            'name' => 'Renamed pixel',
            'identifier' => '123456789',
            'server_side' => true,
            'active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed pixel')
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.has_token', true);

        $this->deleteJson("/api/v1/admin/tracking-integrations/{$created['id']}")
            ->assertOk();

        $this->assertDatabaseMissing('tracking_integrations', ['id' => $created['id']]);
    }

    public function test_a_product_description_from_the_app_is_cleaned(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/v1/admin/products', [
            'name' => 'Rich Cup',
            'original_price' => 500,
            'description' => '<p>Hello <strong>world</strong><script>alert(1)</script></p>',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Rich Cup');

        $this->assertDatabaseHas('products', [
            'name' => 'Rich Cup',
            'description' => '<p>Hello <strong>world</strong></p>',
        ]);
    }
}
