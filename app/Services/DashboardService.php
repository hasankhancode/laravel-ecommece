<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private const int DEFAULT_RANGE_DAYS = 30;

    private const int LIST_SIZE = 5;

    /**
     * Build the dashboard analytics payload for a date range.
     *
     * @return array<string, mixed>
     */
    public function buildData(?string $fromQuery = null, ?string $toQuery = null): array
    {
        [$start, $end, $days] = $this->window($fromQuery ?? '', $toQuery ?? '');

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
                    'share' => $everything === 0 ? 0.0 : round($sold / $everything * 100, 4),
                ];
            })
            ->filter(fn (array $row): bool => $row['category'] !== null)
            ->values()
            ->all();
    }

    /**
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
     * @param  array<string, int>  $counts
     */
    private function successRate(array $counts): float
    {
        $total = array_sum($counts);

        return $total === 0 ? 0.0 : round(($counts[Order::STATUS_DELIVERED] ?? 0) / $total * 100, 4);
    }

    /**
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
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: int}
     */
    private function window(string $fromQuery, string $toQuery): array
    {
        $from = $this->isoDate($fromQuery);
        $through = $this->isoDate($toQuery) ?? CarbonImmutable::today();

        $from ??= $through->subDays(self::DEFAULT_RANGE_DAYS - 1);

        if ($through->lessThan($from)) {
            [$from, $through] = [$through, $from];
        }

        $start = $from->startOfDay();
        $end = $through->addDay()->startOfDay();

        return [$start, $end, (int) $start->diffInDays($end)];
    }

    private function isoDate(string $value): ?CarbonImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date === false ? null : CarbonImmutable::instance($date);
    }

    private function ordersBetween(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Order::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end);
    }

    private function earnedBetween(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $this->ordersBetween($start, $end)->earned();
    }

    /**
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

    private function delta(int|float $current, int|float $previous): ?float
    {
        return $previous <= 0 ? null : (($current - $previous) / $previous) * 100;
    }

    /**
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

    private function money(int|float $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
