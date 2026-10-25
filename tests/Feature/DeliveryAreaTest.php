<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\DeliveryArea;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryAreaTest extends TestCase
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

    public function test_the_list_runs_in_sort_order(): void
    {
        DeliveryArea::factory()->sorted(5)->create(['name' => 'Fifth']);
        DeliveryArea::factory()->sorted(1)->create(['name' => 'First']);

        $this->get(route('admin.settings.delivery-areas.index'))
            ->assertOk()
            ->assertSeeInOrder(['First', 'Fifth']);
    }

    public function test_an_area_is_created(): void
    {
        $this->post(route('admin.settings.delivery-areas.store'), [
            'name' => 'Inside Dhaka',
            'charge' => '60',
            'description' => 'Delivered in 1 to 2 days.',
            'sort_order' => 1,
            'status' => DeliveryArea::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.settings.delivery-areas.index'));

        $area = DeliveryArea::query()->firstOrFail();

        $this->assertSame('Inside Dhaka', $area->name);
        $this->assertSame('60.00', $area->charge);
        $this->assertSame(1, $area->sort_order);
    }

    public function test_a_blank_sort_order_stores_zero(): void
    {
        $this->post(route('admin.settings.delivery-areas.store'), [
            'name' => 'Anywhere',
            'charge' => '100',
            'sort_order' => '',
            'status' => DeliveryArea::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.settings.delivery-areas.index'));

        $this->assertSame(0, DeliveryArea::query()->firstOrFail()->sort_order);
    }

    public function test_a_duplicate_name_is_refused(): void
    {
        DeliveryArea::factory()->create(['name' => 'Inside Dhaka']);

        $this->from(route('admin.settings.delivery-areas.create'))
            ->post(route('admin.settings.delivery-areas.store'), [
                'name' => 'Inside Dhaka',
                'charge' => '60',
                'sort_order' => 0,
                'status' => DeliveryArea::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_an_empty_charge_is_refused(): void
    {
        $this->from(route('admin.settings.delivery-areas.create'))
            ->post(route('admin.settings.delivery-areas.store'), [
                'name' => 'Inside Dhaka',
                'charge' => '',
                'sort_order' => 0,
                'status' => DeliveryArea::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('charge');
    }

    public function test_an_area_is_updated(): void
    {
        $area = DeliveryArea::factory()->create(['name' => 'Inside Dhaka', 'charge' => 60]);

        $this->put(route('admin.settings.delivery-areas.update', $area), [
            'name' => 'Inside Dhaka City',
            'charge' => '75.50',
            'sort_order' => 2,
            'status' => DeliveryArea::STATUS_INACTIVE,
        ])->assertRedirect(route('admin.settings.delivery-areas.index'));

        $area->refresh();

        $this->assertSame('Inside Dhaka City', $area->name);
        $this->assertSame('75.50', $area->charge);
        $this->assertSame(DeliveryArea::STATUS_INACTIVE, $area->status);
    }

    public function test_an_area_is_deleted(): void
    {
        $area = DeliveryArea::factory()->create();

        $this->delete(route('admin.settings.delivery-areas.destroy', $area))
            ->assertRedirect(route('admin.settings.delivery-areas.index'));

        $this->assertDatabaseMissing('delivery_areas', ['id' => $area->getKey()]);
    }

    public function test_the_toggle_flips_an_area_on_and_off(): void
    {
        $area = DeliveryArea::factory()->create(['status' => DeliveryArea::STATUS_ACTIVE]);

        $this->patch(route('admin.settings.delivery-areas.toggle', $area))->assertRedirect();
        $this->assertSame(DeliveryArea::STATUS_INACTIVE, $area->refresh()->status);

        $this->patch(route('admin.settings.delivery-areas.toggle', $area))->assertRedirect();
        $this->assertSame(DeliveryArea::STATUS_ACTIVE, $area->refresh()->status);
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->get(route('admin.settings.delivery-areas.index'))->assertForbidden();
    }
}
