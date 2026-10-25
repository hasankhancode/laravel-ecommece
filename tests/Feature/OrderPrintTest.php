<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPrintTest extends TestCase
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

    public function test_the_invoice_sheet_prints_only_the_orders_it_was_given(): void
    {
        $chosen = Order::factory()->create(['name' => 'Rakib Hasan']);
        $other = Order::factory()->create(['name' => 'Nusrat Jahan']);

        $this->get(route('admin.orders.print.invoice', ['ids' => [$chosen->getKey()]]))
            ->assertOk()
            ->assertSee('INVOICE')
            ->assertSee('Rakib Hasan')
            ->assertDontSee('Nusrat Jahan');
    }

    public function test_both_sheets_mark_the_orders_they_print(): void
    {
        $chosen = Order::factory()->create();
        $other = Order::factory()->create();

        $this->get(route('admin.orders.print.invoice', ['ids' => [$chosen->getKey()]]))->assertOk();

        $this->assertTrue($chosen->refresh()->printed);
        $this->assertFalse($other->refresh()->printed, 'An order that was not chosen must stay unprinted.');

        $this->get(route('admin.orders.print.sticker', ['ids' => [$other->getKey()]]))->assertOk();

        $this->assertTrue($other->refresh()->printed);
    }

    public function test_the_sticker_carries_a_barcode_and_the_shop_details(): void
    {
        $order = Order::factory()->create(['name' => 'Rakib Hasan']);

        $this->get(route('admin.orders.print.sticker', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            // The bars are drawn into the page, not fetched by script.
            ->assertSee('<svg', false)
            ->assertSee('Total cash collection');
    }

    public function test_both_sheets_carry_the_note_kept_on_the_order(): void
    {
        $order = Order::factory()->create(['note' => 'Call before delivery, the gate is locked.']);

        $this->get(route('admin.orders.print.invoice', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertSee('Call before delivery, the gate is locked.');

        $this->get(route('admin.orders.print.sticker', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertSee('Call before delivery, the gate is locked.');
    }

    public function test_a_note_jotted_through_the_comment_action_prints_when_the_field_is_empty(): void
    {
        $order = Order::factory()->create([
            'note' => null,
            'comments' => "Ayesha Rahman · 20 Oct 2026 10:00 · hold the parcel\nAyesha Rahman · 21 Oct 2026 12:00 · deliver after 5pm",
        ]);

        $this->get(route('admin.orders.print.invoice', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertSee('deliver after 5pm')
            // The newest line is the note in force; the log behind it is not the note.
            ->assertDontSee('hold the parcel');

        $this->get(route('admin.orders.print.sticker', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertSee('deliver after 5pm');
    }

    public function test_an_order_with_no_note_prints_none(): void
    {
        $order = Order::factory()->create(['note' => null, 'comments' => null]);

        $this->get(route('admin.orders.print.invoice', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertDontSee('Note</p>', false);

        $this->get(route('admin.orders.print.sticker', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertDontSee('Note:');
    }

    public function test_both_sheets_name_the_courier_and_its_tracking_id(): void
    {
        $courier = Courier::factory()->create(['name' => 'Steadfast']);
        $order = Order::factory()->create();

        OrderShipment::factory()->create([
            'order_id' => $order->getKey(),
            'courier_id' => $courier->getKey(),
            'tracking_id' => 'SF-778899',
        ]);

        $this->get(route('admin.orders.print.invoice', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertSee('Steadfast')
            ->assertSee('SF-778899');

        $this->get(route('admin.orders.print.sticker', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertSee('Steadfast')
            ->assertSee('SF-778899');
    }

    public function test_a_sheet_for_an_unbooked_order_names_no_courier(): void
    {
        $order = Order::factory()->create();

        $this->get(route('admin.orders.print.invoice', ['ids' => [$order->getKey()]]))
            ->assertOk()
            ->assertDontSee('Courier');
    }

    public function test_an_empty_selection_renders_a_sheet_with_nothing_on_it(): void
    {
        Order::factory()->create();

        $this->get(route('admin.orders.print.invoice'))
            ->assertOk()
            ->assertSee('No orders were chosen to print.');
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->get(route('admin.orders.print.invoice'))->assertForbidden();
        $this->get(route('admin.orders.print.sticker'))->assertForbidden();
    }
}
