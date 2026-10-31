<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * How many days the page opens on when the URL names no range.
     */
    private const int DEFAULT_RANGE_DAYS = 30;

    /**
     * How many rows each of the three lists shows.
     */
    private const int LIST_SIZE = 5;

    /**
     * The console landing page: what the shop took, what came in, and what is selling.
     */
    public function __invoke(Request $request): View
    {
        return view('admin.dashboard', $this->data($request));
    }

    /**
     * The dashboard's data, shared by the Blade page and the mobile API.
     *
     * @return array<string, mixed>
     */
    public function data(Request $request): array
    {
        [$start, $end, $days] = $this->window($request);

        $summary = $this->summary($start, $end);
        $previous = $this->summary($start->subDays($days), $start);

        $states = $this->statusCounts($start, $end);

        return [
            'from' => $start->toDateString(),
            'to' => $end->subDay()->toDateString(),
            'days' => $days,
            'cards' => $this->cards($summary, $previous),
            'states' => $this->buckets($states),
            'successRate' => $this->successRate($states),
            'chart' => [
                'series' => $this->series($start, $end),
                'slices' => $this->slices($states),
                'labels' => [
                    'revenue' => __('Revenue'),
                    'orders' => __('Orders'),
                ],
            ],
            'recentOrders' => $this->recentOrders(),
            'bestSellers' => $this->bestSellers($start, $end),
            'bestCategories' => $this->bestCategories($start, $end),
        ];
    }

    /**
     * The last few orders taken, whatever became of them: this list is the shop's activity
     * rather than its takings, so a cancelled order belongs on it.
     *
     * @return EloquentCollection<int, Order>
     */
    private function recentOrders(): EloquentCollection
    {
        return Order::query()
            ->with(['items.product.images'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIST_SIZE)
            ->get();
    }

    /**
     * The window's takings grouped by product: what sold, and how many of it. A line whose
     * product has since left the catalog has nothing to rank, and is left out.
     *
     * @return list<array{product: Product, sold: int}>
     */
    private function bestSellers(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = $this->soldBy('order_items.product_id', $start, $end);

        $products = Product::query()
            ->with(['category', 'images'])
            ->whereKey($rows->pluck('group_id'))
            ->get()
            ->keyBy('id');

        return $rows
            ->map(fn (object $row): array => ['product' => $products->get($row->group_id), 'sold' => (int) $row->sold])
            ->filter(fn (array $row): bool => $row['product'] !== null)
            ->values()
            ->all();
    }

    /**
     * The lines the shop sold, as a query over `order_items` joined to the order that holds
     * them. The join is raw, so the order's own soft-delete scope does not reach it: a
     * binned order is excluded here by hand, or its lines would go on being counted for the
     * shop's best sellers after the order was taken off the list.
     */
    private function soldLines(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.created_at', '>=', $start)
            ->where('orders.created_at', '<', $end)
            ->whereIn('orders.status', Order::earnedStatuses());
    }

    /**
     * The window's takings grouped by the category its products sit in, with each one's
     * share of everything sold so the bars can be compared with one another.
     *
     * @return list<array{category: Category, sold: int, share: float}>
     */
    private function bestCategories(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = $this->soldLines($start, $end)
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->groupBy('products.category_id')
            ->orderByDesc('sold')
            ->limit(self::LIST_SIZE)
            ->get([
                DB::raw('products.category_id as group_id'),
                DB::raw('sum(order_items.quantity) as sold'),
            ]);

        $categories = Category::query()
            ->whereKey($rows->pluck('group_id'))
            ->get()
            ->keyBy('id');

        // Every unit sold in the window, not just the ones in the top five, so a bar means
        // the same thing on every row — and counted off the same lines the rows are, or a
        // share would be measured against a population it is not part of.
        $everything = (int) $this->soldLines($start, $end)
            ->whereNotNull('order_items.product_id')
            ->sum('order_items.quantity');

        return $rows
            ->map(function (object $row) use ($categories, $everything): array {
                $category = $categories->get($row->group_id);
                $sold = (int) $row->sold;

                return [
                    'category' => $category,
                    'sold' => $sold,
                    // Rounded to a float on purpose: PHP hands back an int when the division
                    // comes out even, and a share that is sometimes an int and sometimes a
                    // float is a share nothing can compare reliably.
                    'share' => $everything === 0 ? 0.0 : round($sold / $everything * 100, 4),
                ];
            })
            ->filter(fn (array $row): bool => $row['category'] !== null)
            ->values()
            ->all();
    }

    /**
     * Units sold in the window, grouped by one column of the joined lines.
     *
     * @return Collection<int, object>
     */
    private function soldBy(string $column, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return $this->soldLines($start, $end)
            ->whereNotNull($column)
            ->groupBy($column)
            ->orderByDesc('sold')
            ->limit(self::LIST_SIZE)
            ->get([
                DB::raw($column.' as group_id'),
                DB::raw('sum(order_items.quantity) as sold'),
            ]);
    }

    /**
     * How many orders sit in each of the shop's own statuses, inside the window.
     *
     * @return array<string, int>
     */
    private function statusCounts(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return Order::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (int|string $count): int => (int) $count)
            ->all();
    }

    /**
     * The five buckets the state cards read: Pending takes the two states nothing has
     * happened to yet, and the fourth takes both a cancelled and a returned order, which is
     * why it says both. They partition every order exactly once.
     *
     * @param  array<string, int>  $counts
     * @return array{delivered: int, transit: int, pending: int, cancelled: int, total: int}
     */
    private function buckets(array $counts): array
    {
        $of = fn (string $status): int => $counts[$status] ?? 0;

        return [
            'delivered' => $of(Order::STATUS_DELIVERED),
            'transit' => $of(Order::STATUS_SHIPPED),
            'pending' => $of(Order::STATUS_NEW) + $of(Order::STATUS_CONFIRMED),
            'cancelled' => $of(Order::STATUS_CANCELLED) + $of(Order::STATUS_RETURNED),
            'total' => array_sum($counts),
        ];
    }

    /**
     * The share of the window's orders that arrived.
     *
     * @param  array<string, int>  $counts
     */
    private function successRate(array $counts): float
    {
        $total = array_sum($counts);

        // Rounded for the same reason the category shares are: exact integer division comes
        // back as an int in PHP, and a rate that changes type with the numbers is a rate
        // nothing can compare reliably.
        return $total === 0 ? 0.0 : round(($counts[Order::STATUS_DELIVERED] ?? 0) / $total * 100, 4);
    }

    /**
     * The doughnut's slices, in the order the page names them. The last carries both a
     * cancelled and a returned order, so the slices still cover every order and the circle's
     * centre total is the number the Total orders card carries.
     *
     * Each slice carries the design token it is painted from, so the ring and the legend
     * beneath it cannot drift apart: the view writes the same variable the script reads.
     *
     * @param  array<string, int>  $counts
     * @return list<array{key: string, label: string, value: int, token: string}>
     */
    private function slices(array $counts): array
    {
        return [
            ['key' => 'new', 'label' => __('New'), 'value' => $counts[Order::STATUS_NEW] ?? 0, 'token' => '--color-accent'],
            ['key' => 'confirmed', 'label' => __('Confirmed'), 'value' => $counts[Order::STATUS_CONFIRMED] ?? 0, 'token' => '--color-accent-deep'],
            ['key' => 'shipped', 'label' => __('Shipped'), 'value' => $counts[Order::STATUS_SHIPPED] ?? 0, 'token' => '--color-ink-soft'],
            ['key' => 'delivered', 'label' => __('Delivered'), 'value' => $counts[Order::STATUS_DELIVERED] ?? 0, 'token' => '--color-success'],
            [
                'key' => 'lost',
                'label' => __('Cancelled or returned'),
                'value' => ($counts[Order::STATUS_CANCELLED] ?? 0) + ($counts[Order::STATUS_RETURNED] ?? 0),
                'token' => '--color-danger',
            ],
        ];
    }

    /**
     * What the shop took, and how many orders it took it on, for every day of the window.
     * A day with nothing on it is a point worth zero rather than a missing one, so the line
     * never draws a straight run across a closed week.
     *
     * `labels` are the dates themselves, which the table beneath the chart reads; `axis` is
     * the same days in the console's own short form, which is what the axis shows. Both are
     * built here rather than in the browser, so the month names come from the app's locale.
     *
     * Money is in minor units, so the axis can be formatted the way every other figure in
     * the console is.
     *
     * @return array{labels: list<string>, axis: list<string>, revenue: list<int>, orders: list<int>}
     */
    private function series(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = $this->earnedBetween($start, $end)
            ->selectRaw('date(created_at) as day, count(*) as orders, sum(total) as takings')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $labels = [];
        $axis = [];
        $revenue = [];
        $orders = [];

        for ($day = $start; $day->lessThan($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $row = $rows->get($key);

            $labels[] = $key;
            $axis[] = $day->format('d M');
            $orders[] = (int) ($row->orders ?? 0);
            $revenue[] = (int) round((float) ($row->takings ?? 0) * 100);
        }

        return ['labels' => $labels, 'axis' => $axis, 'revenue' => $revenue, 'orders' => $orders];
    }

    /**
     * The window the page reads: whole days, half open at the end so the last day counts in
     * full and the column stays comparable without a function wrapped around it.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: int}
     */
    private function window(Request $request): array
    {
        $from = $this->isoDate((string) $request->query('from', ''));
        $through = $this->isoDate((string) $request->query('to', '')) ?? CarbonImmutable::today();

        $from ??= $through->subDays(self::DEFAULT_RANGE_DAYS - 1);

        // A range given backwards is read forwards: the reader picked two days, and the
        // order they landed in is not a mistake worth a message.
        if ($through->lessThan($from)) {
            [$from, $through] = [$through, $from];
        }

        $start = $from->startOfDay();
        $end = $through->addDay()->startOfDay();

        return [$start, $end, (int) $start->diffInDays($end)];
    }

    /**
     * The day a URL carries, or null when it is missing or is not a date.
     */
    private function isoDate(string $value): ?CarbonImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date === false ? null : CarbonImmutable::instance($date);
    }

    /**
     * The orders placed inside one window, whatever became of them.
     */
    private function ordersBetween(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Order::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end);
    }

    /**
     * The orders the shop earned something on, inside one window.
     */
    private function earnedBetween(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $this->ordersBetween($start, $end)->earned();
    }

    /**
     * The four numbers behind the cards, for one window.
     *
     * Two families of number live here and they are counted differently on purpose. The
     * takings — revenue and the average — count only what the shop earned, because a
     * cancelled order is not money. The counts count every order placed, cancelled ones
     * included, so the total on the card is the same total the state cards and the doughnut
     * carry. The average divides the takings by the orders that earned them, so it stays
     * the value of a sale that stuck.
     *
     * Money is counted in minor units, so a thousand orders do not leave a float with a
     * decimal tail.
     *
     * @return array{revenue: int, orders: int, earned: int, customers: int, average: float}
     */
    private function summary(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $earned = $this->earnedBetween($start, $end)->count();
        $revenue = (int) round((float) $this->earnedBetween($start, $end)->sum('total') * 100);

        $customers = Customer::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->count();

        return [
            'revenue' => $revenue,
            'orders' => $this->ordersBetween($start, $end)->count(),
            'earned' => $earned,
            'customers' => $customers,
            'average' => $earned === 0 ? 0.0 : $revenue / $earned,
        ];
    }

    /**
     * How far a number moved against the window before it. A window that held nothing has
     * no percentage to give, so it reads as null rather than as an invented infinity.
     */
    private function delta(int|float $current, int|float $previous): ?float
    {
        return $previous <= 0 ? null : (($current - $previous) / $previous) * 100;
    }

    /**
     * The four cards, ready to render. The key selects the glyph in the view; `money` says
     * whether the value carries the currency mark; the numbers are written the way every
     * other figure in the console is, bare and two places, so a card and a table cell read
     * the same.
     *
     * @param  array{revenue: int, orders: int, earned: int, customers: int, average: float}  $summary
     * @param  array{revenue: int, orders: int, earned: int, customers: int, average: float}  $previous
     * @return list<array{key: string, value: string, money: bool, delta: float|null}>
     */
    private function cards(array $summary, array $previous): array
    {
        return [
            [
                'key' => 'revenue',
                'value' => $this->money($summary['revenue']),
                'money' => true,
                'delta' => $this->delta($summary['revenue'], $previous['revenue']),
            ],
            [
                'key' => 'orders',
                'value' => (string) $summary['orders'],
                'money' => false,
                'delta' => $this->delta($summary['orders'], $previous['orders']),
            ],
            [
                'key' => 'customers',
                'value' => (string) $summary['customers'],
                'money' => false,
                'delta' => $this->delta($summary['customers'], $previous['customers']),
            ],
            [
                'key' => 'average',
                'value' => $this->money($summary['average']),
                'money' => true,
                'delta' => $this->delta($summary['average'], $previous['average']),
            ],
        ];
    }

    /**
     * Minor units as the console writes money.
     */
    private function money(int|float $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
