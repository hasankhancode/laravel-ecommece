<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponControllerTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create(['name' => 'Ayesha Rahman']);

        $this->admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($this->admin, 'admin');
    }

    public function test_the_index_counts_the_coupons_by_state(): void
    {
        Coupon::factory()->create(['used_count' => 3]);
        Coupon::factory()->expired()->create();
        Coupon::factory()->inactive()->create();

        $this->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertViewHas('total', 3)
            ->assertViewHas('active', 1)
            ->assertViewHas('expired', 1)
            ->assertViewHas('used', 3);
    }

    public function test_a_percentage_coupon_is_stored_upper_cased_with_its_cap(): void
    {
        $this->post(route('admin.coupons.store'), [
            'code' => 'summer10',
            'name' => 'Summer',
            'discount_type' => Coupon::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'max_discount' => 200,
            'min_order_value' => 1000,
            'scope' => Coupon::SCOPE_ALL,
            'status' => Coupon::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::query()->firstOrFail();

        $this->assertSame('SUMMER10', $coupon->code);
        $this->assertSame('200.00', $coupon->max_discount);
        $this->assertSame('1000.00', $coupon->min_order_value);
    }

    public function test_a_free_delivery_coupon_stores_no_value_or_cap(): void
    {
        $this->post(route('admin.coupons.store'), [
            'code' => 'FREESHIP',
            'name' => 'Free ship',
            'discount_type' => Coupon::DISCOUNT_FREE_DELIVERY,
            'discount_value' => 50,
            'max_discount' => 99,
            'scope' => Coupon::SCOPE_ALL,
            'status' => Coupon::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::query()->firstOrFail();

        $this->assertNull($coupon->discount_value);
        $this->assertNull($coupon->max_discount);
    }

    public function test_a_percentage_over_a_hundred_is_refused(): void
    {
        $this->from(route('admin.coupons.create'))
            ->post(route('admin.coupons.store'), [
                'code' => 'PCT150',
                'name' => 'Too big',
                'discount_type' => Coupon::DISCOUNT_PERCENTAGE,
                'discount_value' => 150,
                'scope' => Coupon::SCOPE_ALL,
                'status' => Coupon::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('discount_value');
    }

    public function test_a_products_scope_needs_at_least_one_product(): void
    {
        $this->from(route('admin.coupons.create'))
            ->post(route('admin.coupons.store'), [
                'code' => 'NOPICK',
                'name' => 'No picks',
                'discount_type' => Coupon::DISCOUNT_FLAT,
                'discount_value' => 50,
                'scope' => Coupon::SCOPE_PRODUCTS,
                'status' => Coupon::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('product_ids');
    }

    public function test_the_scope_picks_are_saved_and_switching_scope_clears_the_other(): void
    {
        $products = Product::factory()->count(2)->create();
        $category = Category::factory()->create();

        $this->post(route('admin.coupons.store'), [
            'code' => 'PICKED',
            'name' => 'Picked',
            'discount_type' => Coupon::DISCOUNT_FLAT,
            'discount_value' => 50,
            'scope' => Coupon::SCOPE_PRODUCTS,
            'product_ids' => $products->pluck('id')->all(),
            'status' => Coupon::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::query()->firstOrFail();

        $this->assertEqualsCanonicalizing(
            $products->pluck('id')->all(),
            $coupon->products()->pluck('products.id')->all(),
        );
        $this->assertSame(0, $coupon->categories()->count());

        $this->put(route('admin.coupons.update', $coupon), [
            'code' => 'PICKED',
            'name' => 'Picked',
            'discount_type' => Coupon::DISCOUNT_FLAT,
            'discount_value' => 50,
            'scope' => Coupon::SCOPE_CATEGORIES,
            'category_ids' => [$category->getKey()],
            'status' => Coupon::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon->refresh();

        $this->assertSame(0, $coupon->products()->count());
        $this->assertSame(1, $coupon->categories()->count());
    }

    public function test_a_duplicate_code_is_refused(): void
    {
        Coupon::factory()->create(['code' => 'TAKEN']);

        $this->from(route('admin.coupons.create'))
            ->post(route('admin.coupons.store'), [
                'code' => 'taken',
                'name' => 'Dup',
                'discount_type' => Coupon::DISCOUNT_FLAT,
                'discount_value' => 50,
                'scope' => Coupon::SCOPE_ALL,
                'status' => Coupon::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_deleting_a_coupon_removes_its_scope_rows(): void
    {
        $coupon = Coupon::factory()->create();
        $coupon->products()->attach(Product::factory()->create());

        $this->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.coupons.index'));

        $this->assertDatabaseMissing('coupons', ['id' => $coupon->getKey()]);
        $this->assertDatabaseMissing('coupon_product', ['coupon_id' => $coupon->getKey()]);
    }

    public function test_the_toggle_flips_a_coupon_on_and_off(): void
    {
        $coupon = Coupon::factory()->create(['status' => Coupon::STATUS_ACTIVE]);

        $this->patch(route('admin.coupons.toggle', $coupon))->assertRedirect();
        $this->assertSame(Coupon::STATUS_INACTIVE, $coupon->refresh()->status);

        $this->patch(route('admin.coupons.toggle', $coupon))->assertRedirect();
        $this->assertSame(Coupon::STATUS_ACTIVE, $coupon->refresh()->status);
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->get(route('admin.coupons.index'))->assertForbidden();
    }
}
