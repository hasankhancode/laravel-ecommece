<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderRowActionTest extends TestCase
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

    public function test_a_comment_is_appended_to_the_orders_own_record(): void
    {
        $order = Order::factory()->create(['comments' => 'First line.']);

        $this->post(route('admin.orders.comment', $order), ['comment' => 'Called the customer.'])
            ->assertRedirect();

        $comments = $order->refresh()->comments;

        $this->assertStringContainsString('First line.', $comments);
        $this->assertStringContainsString('Called the customer.', $comments);
        $this->assertStringContainsString('Ayesha Rahman', $comments, 'A line says who wrote it.');
    }

    public function test_a_comment_with_nothing_in_it_is_refused(): void
    {
        $order = Order::factory()->create(['comments' => null]);

        $this->post(route('admin.orders.comment', $order), ['comment' => ''])
            ->assertSessionHasErrors('comment');

        $this->assertNull($order->refresh()->comments);
    }

    public function test_a_refused_comment_comes_back_with_the_order_it_belongs_to(): void
    {
        $order = Order::factory()->create();

        $this->post(route('admin.orders.comment', $order), ['comment' => ''])
            ->assertSessionHas('comment_order', $order->getKey());
    }

    public function test_moving_an_order_writes_the_step_the_edit_form_would_write(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_NEW]);

        $this->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_SHIPPED])
            ->assertRedirect();

        $this->assertSame(Order::STATUS_SHIPPED, $order->refresh()->status);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->getKey(),
            'admin_id' => $this->admin->getKey(),
            'from_status' => Order::STATUS_NEW,
            'to_status' => Order::STATUS_SHIPPED,
        ]);
    }

    public function test_moving_an_order_to_the_status_it_already_holds_writes_no_step(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_NEW]);

        $this->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_NEW])
            ->assertRedirect();

        $this->assertSame(0, $order->refresh()->statusHistories()->count());
    }

    public function test_a_status_the_shop_does_not_use_is_refused(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_NEW]);

        $this->patch(route('admin.orders.status', $order), ['status' => 'teleported'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Order::STATUS_NEW, $order->refresh()->status);
    }

    public function test_the_list_shows_the_newest_comment_line_and_offers_to_take_the_page(): void
    {
        Order::factory()->create(['comments' => "Older line.\nNewest line."]);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Newest line.')
            ->assertDontSee('Older line.')
            ->assertSee('data-select-all-box', false);
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $order = Order::factory()->create();
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->post(route('admin.orders.comment', $order), ['comment' => 'Nope.'])->assertForbidden();
        $this->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_SHIPPED])->assertForbidden();

        $this->assertNull($order->refresh()->comments);
    }
}
