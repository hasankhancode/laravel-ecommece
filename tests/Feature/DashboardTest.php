<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Admin::factory()->create(['name' => 'Ayesha Rahman']);

        $admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($admin, 'admin');
    }

    public function test_the_cards_read_the_orders_the_shop_earned_inside_the_range(): void
    {
        $this->orderAt('2026-10-05 10:00:00', Order::STATUS_NEW, '1000.00');
        $this->orderAt('2026-10-06 10:00:00', Order::STATUS_DELIVERED, '500.00');
        // Outside the window, and so invisible to every card.
        $this->orderAt('2026-09-01 10:00:00', Order::STATUS_NEW, '9999.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('cards', fn (array $cards): bool => $cards[0]['value'] === '1500.00'
                && $cards[1]['value'] === '2'
                && $cards[3]['value'] === '750.00')
            ->assertSee('1500.00');
    }

    public function test_a_cancelled_or_returned_order_is_not_revenue(): void
    {
        $this->orderAt('2026-10-05 10:00:00', Order::STATUS_CONFIRMED, '100.00');
        $this->orderAt('2026-10-06 10:00:00', Order::STATUS_CANCELLED, '900.00');
        $this->orderAt('2026-10-07 10:00:00', Order::STATUS_RETURNED, '500.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            // The takings count the one order that stuck; the count counts all three, so it
            // is the same number the state cards and the doughnut carry.
            ->assertViewHas('cards', fn (array $cards): bool => $cards[0]['value'] === '100.00'
                && $cards[1]['value'] === '3'
                && $cards[3]['value'] === '100.00')
            ->assertViewHas('states', fn (array $states): bool => $states['total'] === 3);
    }

    public function test_the_delta_measures_against_the_window_before_the_range(): void
    {
        // Ten days asked for, so ten days compared against: 21 to 30 September.
        $this->orderAt('2026-09-25 10:00:00', Order::STATUS_NEW, '500.00');
        $this->orderAt('2026-10-05 10:00:00', Order::STATUS_NEW, '1000.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('cards', fn (array $cards): bool => $cards[0]['delta'] === 100.0
                && $cards[1]['delta'] === 0.0);
    }

    public function test_a_window_that_held_nothing_offers_no_percentage(): void
    {
        $this->orderAt('2026-10-05 10:00:00', Order::STATUS_NEW, '1000.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('cards', fn (array $cards): bool => $cards[0]['delta'] === null)
            ->assertSee('no earlier 10 days to compare')
            ->assertDontSee('against the previous');
    }

    public function test_the_range_comes_from_the_url_and_otherwise_opens_on_the_last_thirty_days(): void
    {
        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('from', '2026-10-01')
            ->assertViewHas('to', '2026-10-10')
            ->assertViewHas('days', 10);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('from', now()->subDays(29)->toDateString())
            ->assertViewHas('to', now()->toDateString())
            ->assertViewHas('days', 30);
    }

    public function test_a_range_given_backwards_is_read_forwards(): void
    {
        $this->get(route('admin.dashboard', ['from' => '2026-10-10', 'to' => '2026-10-01']))
            ->assertOk()
            ->assertViewHas('from', '2026-10-01')
            ->assertViewHas('to', '2026-10-10');
    }

    public function test_an_empty_shop_reads_zero_rather_than_dividing_by_nothing(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('cards', fn (array $cards): bool => $cards[0]['value'] === '0.00'
                && $cards[1]['value'] === '0'
                && $cards[2]['value'] === '0'
                && $cards[3]['value'] === '0.00');
    }

    public function test_new_customers_counts_only_those_who_arrived_inside_the_range(): void
    {
        $this->customerAt('2026-10-05 10:00:00');
        $this->customerAt('2026-09-01 10:00:00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('cards', fn (array $cards): bool => $cards[2]['value'] === '1');
    }

    public function test_the_five_state_cards_partition_every_order_exactly_once(): void
    {
        $this->orderAt('2026-10-05 10:00:00', Order::STATUS_DELIVERED, '100.00');
        $this->orderAt('2026-10-05 11:00:00', Order::STATUS_SHIPPED, '100.00');
        $this->orderAt('2026-10-05 12:00:00', Order::STATUS_NEW, '100.00');
        $this->orderAt('2026-10-05 13:00:00', Order::STATUS_CONFIRMED, '100.00');
        $this->orderAt('2026-10-05 14:00:00', Order::STATUS_CANCELLED, '100.00');
        $this->orderAt('2026-10-05 15:00:00', Order::STATUS_RETURNED, '100.00');
        // Outside the window: counted by neither the buckets nor their total.
        $this->orderAt('2026-09-01 10:00:00', Order::STATUS_NEW, '100.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('states', fn (array $states): bool => $states === [
                'delivered' => 1,
                'transit' => 1,
                'pending' => 2,
                'cancelled' => 2,
                'total' => 6,
            ])
            ->assertSee('Cancelled or returned');
    }

    public function test_success_rate_is_the_share_of_orders_that_arrived(): void
    {
        $this->orderAt('2026-10-05 10:00:00', Order::STATUS_DELIVERED, '100.00');
        $this->orderAt('2026-10-06 10:00:00', Order::STATUS_DELIVERED, '100.00');
        $this->orderAt('2026-10-07 10:00:00', Order::STATUS_NEW, '100.00');
        $this->orderAt('2026-10-08 10:00:00', Order::STATUS_CANCELLED, '100.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('successRate', 50.0)
            ->assertSee('50.0%');
    }

    public function test_a_window_with_no_orders_has_no_success_rate_to_report(): void
    {
        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('successRate', 0.0)
            ->assertSee('0.0%');
    }

    public function test_the_chart_payload_covers_every_day_of_the_range_gaps_included(): void
    {
        $this->orderAt('2026-10-03 10:00:00', Order::STATUS_NEW, '100.00');
        $this->orderAt('2026-10-03 11:00:00', Order::STATUS_NEW, '50.00');
        // Outside the window: on the line, and so on neither axis.
        $this->orderAt('2026-10-06 10:00:00', Order::STATUS_DELIVERED, '200.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-05']))
            ->assertOk()
            ->assertViewHas('chart', function (array $chart): bool {
                $series = $chart['series'];

                return $series['labels'] === ['2026-10-01', '2026-10-02', '2026-10-03', '2026-10-04', '2026-10-05']
                    && $series['orders'] === [0, 0, 2, 0, 0]
                    && $series['revenue'] === [0, 0, 15000, 0, 0];
            });
    }

    public function test_a_cancelled_order_is_on_neither_axis_of_the_chart(): void
    {
        $this->orderAt('2026-10-02 10:00:00', Order::STATUS_CANCELLED, '900.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-02']))
            ->assertOk()
            ->assertViewHas('chart', fn (array $chart): bool => $chart['series']['revenue'] === [0, 0]
                && $chart['series']['orders'] === [0, 0]);
    }

    public function test_the_slices_add_up_to_the_number_the_total_orders_card_carries(): void
    {
        $this->orderAt('2026-10-05 10:00:00', Order::STATUS_NEW, '100.00');
        $this->orderAt('2026-10-05 11:00:00', Order::STATUS_CONFIRMED, '100.00');
        $this->orderAt('2026-10-05 12:00:00', Order::STATUS_SHIPPED, '100.00');
        $this->orderAt('2026-10-05 13:00:00', Order::STATUS_DELIVERED, '100.00');
        $this->orderAt('2026-10-05 14:00:00', Order::STATUS_CANCELLED, '100.00');
        $this->orderAt('2026-10-05 15:00:00', Order::STATUS_RETURNED, '100.00');
        $this->orderAt('2026-10-05 16:00:00', Order::STATUS_NEW, '100.00');

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('chart', fn (array $chart): bool => $chart['slices'] === [
                ['key' => 'new', 'label' => 'New', 'value' => 2, 'token' => '--color-accent'],
                ['key' => 'confirmed', 'label' => 'Confirmed', 'value' => 1, 'token' => '--color-accent-deep'],
                ['key' => 'shipped', 'label' => 'Shipped', 'value' => 1, 'token' => '--color-ink-soft'],
                ['key' => 'delivered', 'label' => 'Delivered', 'value' => 1, 'token' => '--color-success'],
                ['key' => 'lost', 'label' => 'Cancelled or returned', 'value' => 2, 'token' => '--color-danger'],
            ] && array_sum(array_column($chart['slices'], 'value')) === 7)
            // The card, the state buckets and the circle all count the same seven orders.
            ->assertViewHas('cards', fn (array $cards): bool => $cards[1]['value'] === '7')
            ->assertViewHas('states', fn (array $states): bool => $states === [
                'delivered' => 1,
                'transit' => 1,
                'pending' => 3,
                'cancelled' => 2,
                'total' => 7,
            ]);
    }

    public function test_the_payload_reaches_the_page(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-payload', false)
            ->assertSee('"from"', false);
    }

    public function test_recent_orders_lists_the_last_five_and_keeps_the_lost_ones(): void
    {
        $orders = [];

        for ($day = 1; $day <= 6; $day++) {
            $orders[$day] = $this->orderAt(
                sprintf('2026-10-%02d 10:00:00', $day),
                $day === 5 ? Order::STATUS_CANCELLED : Order::STATUS_NEW,
                '100.00',
            );
        }

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('recentOrders', fn ($recent): bool => $recent->pluck('id')->all() === [
                $orders[6]->getKey(),
                $orders[5]->getKey(),
                $orders[4]->getKey(),
                $orders[3]->getKey(),
                $orders[2]->getKey(),
            ]);
    }

    public function test_top_selling_products_rank_by_quantity_and_leave_out_what_was_not_sold(): void
    {
        $headphones = Product::factory()->create(['name' => 'Headphones']);
        $sofa = Product::factory()->create(['name' => 'Sofa']);

        $order = $this->orderAt('2026-10-02 10:00:00', Order::STATUS_NEW, '100.00');
        $this->soldItem($order, $headphones, 3);
        $this->soldItem($order, $sofa, 7);

        // A cancelled order's lines are not sales, however many of them there were.
        $lost = $this->orderAt('2026-10-03 10:00:00', Order::STATUS_CANCELLED, '100.00');
        $this->soldItem($lost, $headphones, 50);

        // A line whose product has left the catalog has nothing to rank.
        OrderItem::factory()->create(['order_id' => $order->getKey(), 'product_id' => null, 'quantity' => 99]);

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('bestSellers', fn (array $rows): bool => count($rows) === 2
                && $rows[0]['product']->name === 'Sofa' && $rows[0]['sold'] === 7
                && $rows[1]['product']->name === 'Headphones' && $rows[1]['sold'] === 3);
    }

    public function test_top_categories_carry_each_share_of_everything_sold(): void
    {
        $audio = Category::factory()->create(['name' => 'Audio']);
        $living = Category::factory()->create(['name' => 'Living']);

        $order = $this->orderAt('2026-10-02 10:00:00', Order::STATUS_NEW, '100.00');
        $this->soldItem($order, Product::factory()->create(['category_id' => $audio->getKey()]), 3);
        $this->soldItem($order, Product::factory()->create(['category_id' => $living->getKey()]), 1);

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('bestCategories', fn (array $rows): bool => count($rows) === 2
                && $rows[0]['category']->name === 'Audio' && $rows[0]['sold'] === 3 && $rows[0]['share'] === 75.0
                && $rows[1]['category']->name === 'Living' && $rows[1]['share'] === 25.0);
    }

    public function test_a_binned_order_stops_counting_towards_what_sold(): void
    {
        $product = Product::factory()->create([
            'name' => 'Headphones',
            'category_id' => Category::factory()->create(['name' => 'Gadgets'])->getKey(),
        ]);

        $live = $this->orderAt('2026-10-02 10:00:00', Order::STATUS_NEW, '100.00');
        $this->soldItem($live, $product, 3);

        // Binned, and its lines go with it: a raw join to the orders table does not carry
        // the order's own soft-delete scope, so this is what catches it.
        $binned = $this->orderAt('2026-10-03 10:00:00', Order::STATUS_NEW, '100.00');
        $this->soldItem($binned, $product, 40);
        $binned->delete();

        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-10']))
            ->assertOk()
            ->assertViewHas('bestSellers', fn (array $rows): bool => count($rows) === 1 && $rows[0]['sold'] === 3)
            // The share is measured against the same lines, so the one category left is all
            // of what sold rather than a sliver of a population it is not part of.
            ->assertViewHas('bestCategories', fn (array $rows): bool => count($rows) === 1 && $rows[0]['share'] === 100.0);
    }

    public function test_an_empty_shop_gets_three_real_empty_states(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Recent orders')
            ->assertSee('Top selling products')
            ->assertSee('Top categories')
            ->assertSee('No orders have come in yet.')
            ->assertSee('Nothing has sold in this range yet.')
            ->assertSee('No category has sold anything in this range yet.');
    }

    public function test_the_rail_wordmark_falls_back_to_the_shop_name_when_there_is_no_logo(): void
    {
        // Nothing stored: the application's own name, as every test above sees it.
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['text-white">', 'Laravel']);

        Setting::current()->update(['site_name' => 'RupShika', 'logo_path' => null]);

        // A shop with a name and no logo is named, not labelled with the framework's — in
        // the rail, in the monogram above it, and in the tab.
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['text-white">', 'RupShika'])
            ->assertSee('<title>Dashboard &middot; RupShika</title>', false)
            ->assertDontSee('<title>Dashboard &middot; Laravel</title>', false);
    }

    public function test_the_tab_wears_the_shops_own_icon_and_only_when_it_has_one(): void
    {
        // Nothing uploaded: no link, so the browser falls back to its own icon.
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('<link rel="icon"', false);

        Setting::current()->update(['favicon_path' => 'settings/icon.webp']);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<link rel="icon" href="', false)
            ->assertSee('settings/icon.webp', false);
    }

    public function test_a_visitor_without_a_session_is_sent_to_sign_in(): void
    {
        auth('admin')->logout();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    /**
     * An order placed at a moment, worth an amount. The money is derived from the lines on
     * every model save, so the two columns this test cares about are written straight to the
     * row: this is a fixture, not a shop.
     */
    private function orderAt(string $createdAt, string $status, string $total): Order
    {
        $order = Order::factory()->create(['status' => $status]);

        Order::query()->whereKey($order->getKey())->update([
            'created_at' => $createdAt,
            'total' => $total,
        ]);

        return $order->refresh();
    }

    private function customerAt(string $createdAt): Customer
    {
        $customer = Customer::factory()->create();

        Customer::query()->whereKey($customer->getKey())->update(['created_at' => $createdAt]);

        return $customer->refresh();
    }

    /**
     * Put a line on an order, at the product's own price.
     */
    private function soldItem(Order $order, Product $product, int $quantity): OrderItem
    {
        return OrderItem::factory()->forProduct($product)->create([
            'order_id' => $order->getKey(),
            'quantity' => $quantity,
        ]);
    }
}
