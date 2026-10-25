<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderBulkTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create();
        $this->admin->roles()->attach(Role::factory()->create(['slug' => config('admin.super_admin_role')]));
        $this->actingAs($this->admin, 'admin');
    }

    public function test_a_page_of_orders_moves_to_one_status_and_each_step_is_written_down(): void
    {
        $a = Order::factory()->create(['status' => Order::STATUS_NEW]);
        $b = Order::factory()->create(['status' => Order::STATUS_NEW]);
        $already = Order::factory()->create(['status' => Order::STATUS_SHIPPED]);

        $this->post(route('admin.orders.bulk.status'), [
            'ids' => [$a->getKey(), $b->getKey(), $already->getKey()],
            'status' => Order::STATUS_SHIPPED,
        ])->assertSessionHas('status');

        $this->assertSame(Order::STATUS_SHIPPED, $a->refresh()->status);
        $this->assertSame(Order::STATUS_SHIPPED, $b->refresh()->status);

        $this->assertSame(1, $a->statusHistories()->count());
        $this->assertSame(Order::STATUS_NEW, $a->statusHistories()->first()->from_status);

        // Already there: no step, because nothing moved.
        $this->assertSame(0, $already->statusHistories()->count());
    }

    public function test_a_page_of_orders_is_binned_and_can_come_back(): void
    {
        $orders = Order::factory()->count(3)->create();

        $this->post(route('admin.orders.bulk.delete'), ['ids' => $orders->pluck('id')->all()])
            ->assertSessionHas('status');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(3, Order::withTrashed()->count(), 'A bulk delete is a bin, not a shredder.');
    }

    public function test_an_empty_selection_is_refused(): void
    {
        $this->post(route('admin.orders.bulk.status'), ['ids' => [], 'status' => Order::STATUS_SHIPPED])
            ->assertSessionHasErrors('ids');

        $this->post(route('admin.orders.bulk.delete'), ['ids' => []])
            ->assertSessionHasErrors('ids');
    }

    public function test_a_status_outside_the_list_is_refused(): void
    {
        $order = Order::factory()->create();

        $this->post(route('admin.orders.bulk.status'), [
            'ids' => [$order->getKey()],
            'status' => 'teleported',
        ])->assertSessionHasErrors('status');

        $this->assertSame(Order::STATUS_NEW, $order->refresh()->status);
    }

    public function test_the_selection_bar_offers_a_status_and_a_confirmed_delete(): void
    {
        Order::factory()->create();

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Change status')
            ->assertSee('Delete the selected orders? They move to the bin and can be restored for 29 days.');
    }

    public function test_a_member_without_the_permission_is_refused(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $order = Order::factory()->create();

        $this->post(route('admin.orders.bulk.status'), [
            'ids' => [$order->getKey()],
            'status' => Order::STATUS_SHIPPED,
        ])->assertForbidden();

        $this->post(route('admin.orders.bulk.delete'), ['ids' => [$order->getKey()]])
            ->assertForbidden();

        $this->assertNull(Order::query()->find($order->getKey())?->deleted_at);
    }
}
