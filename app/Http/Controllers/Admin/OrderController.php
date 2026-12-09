<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Order\BulkDeleteOrderRequest;
use App\Http\Requests\Admin\Order\BulkOrderStatusRequest;
use App\Http\Requests\Admin\Order\StoreOrderCommentRequest;
use App\Http\Requests\Admin\Order\StoreOrderRequest;
use App\Http\Requests\Admin\Order\StoreOrderTrackingRequest;
use App\Http\Requests\Admin\Order\UpdateOrderStatusRequest;
use App\Models\Category;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderShipment;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class OrderController extends Controller
{
    private const int PRODUCTS_PER_PAGE = 12;

    private const int ORDERS_PER_PAGE = 20;

    /**
     * @var list<int>
     */
    private const array ORDERS_PER_PAGE_OPTIONS = [20, 50, 100, 200];

    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $filters = $this->listFilters($request);

        $orders = Order::query()
            ->with(['admin', 'customer', 'items.product.images', 'statusHistories.admin', 'shipment.courier'])
            ->when($filters['status'] !== null, fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $this->matchSearch($group, $filters['search']),
            ))
            ->when($filters['from'] !== null, fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== null, fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->orderBy('created_at', $filters['sort'])
            ->orderBy('id', $filters['sort'])
            ->paginate($filters['per_page'])
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => Order::statuses(),
            'counts' => $this->orderService->statusCounts(),
            'query' => $this->queryFor($filters),
            'statusQuery' => Arr::except($this->queryFor($filters), 'status'),
            'perPageOptions' => self::ORDERS_PER_PAGE_OPTIONS,
            'total' => Order::query()->count(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.orders.create', $this->formData($request));
    }

    public function edit(Request $request, Order $order): View
    {
        return view('admin.orders.edit', [
            ...$this->formData($request, $order),
            'title' => __('Order #:id', ['id' => $order->getKey()]),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $products = $this->productQuery($this->filters($request))
            ->paginate(self::PRODUCTS_PER_PAGE);

        return response()->json([
            'html' => view('admin.orders._product-cards', ['products' => $products])->render(),
            'next_page' => $products->hasMorePages() ? $products->currentPage() + 1 : null,
            'total' => $products->total(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->orderService->saveOrder($this->orderPayload($request), auth('admin')->id());
        $shipment = $this->book($request, $order);

        return redirect()
            ->route('admin.orders.index')
            ->with('status', __('Order #:id created for :name.', [
                'id' => $order->getKey(),
                'name' => $order->name,
            ]))
            ->with($this->courierFlash($shipment));
    }

    public function update(StoreOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orderService->saveOrder($this->orderPayload($request), auth('admin')->id(), $order);
        $shipment = $this->book($request, $order);

        return redirect()
            ->route('admin.orders.index')
            ->with('status', __('Order #:id updated.', ['id' => $order->getKey()]))
            ->with($this->courierFlash($shipment));
    }

    public function destroy(Order $order): RedirectResponse
    {
        $id = $order->getKey();
        $order->delete();

        return redirect()
            ->route('admin.orders.index')
            ->with('status', __('Order #:id deleted.', ['id' => $id]));
    }

    public function bulkStatus(BulkOrderStatusRequest $request): RedirectResponse
    {
        $status = (string) $request->validated('status');
        $moved = $this->orderService->bulkStatus($request->validated('ids'), $status, auth('admin')->id());

        return back()->with('status', trans_choice(
            '{0}Nothing moved: those orders already stood there.|{1}:count order moved to :status.|[2,*]:count orders moved to :status.',
            $moved,
            ['status' => Str::headline($status)],
        ));
    }

    public function bulkDelete(BulkDeleteOrderRequest $request): RedirectResponse
    {
        $deleted = $this->orderService->bulkDelete($request->validated('ids'));

        return back()->with('status', trans_choice(
            '{1}:count order moved to the bin.|[2,*]:count orders moved to the bin.',
            $deleted,
            [],
        ));
    }

    public function comment(StoreOrderCommentRequest $request, Order $order): RedirectResponse
    {
        $this->orderService->addComment(
            $order,
            (string) $request->validated('comment'),
            auth('admin')->user()?->name,
        );

        return back()->with('status', __('Comment added to order #:id.', ['id' => $order->getKey()]));
    }

    public function changeStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $this->orderService->changeStatus($order, (string) $request->validated('status'), auth('admin')->id());

        return back()->with('status', __('Order #:id is now :status.', [
            'id' => $order->getKey(),
            'status' => $order->statusLabel(),
        ]));
    }

    public function printInvoice(Request $request): View
    {
        return view('admin.orders.print.invoice', [
            'orders' => $this->ordersToPrint($request),
            'shop' => Setting::current(),
        ]);
    }

    public function printSticker(Request $request): View
    {
        $orders = $this->ordersToPrint($request);

        return view('admin.orders.print.sticker', [
            'orders' => $orders,
            'shop' => Setting::current(),
            'barcodes' => $this->orderBarcodes($orders),
        ]);
    }

    public function retryShipment(Request $request, Order $order): RedirectResponse
    {
        $shipment = $order->shipment;

        abort_if($shipment === null || $shipment->isBooked(), 404);

        if ($shipment->state === OrderShipment::STATE_UNKNOWN && ! $request->boolean('checked')) {
            return back()->with('error', __('Check the courier panel first: a timed-out request may already have booked this parcel.'));
        }

        $courier = $shipment->courier;

        $result = $this->orderService->bookShipment($order, $courier->getKey(), [
            'city' => $shipment->city_id,
            'zone' => $shipment->zone_id,
            'area' => $shipment->area_id,
        ]);

        if ($result?->needsAction()) {
            return back()->with('error', __('The courier still did not take it: :reason', [
                'reason' => (string) $result->last_error,
            ]));
        }

        return back()->with('status', __('Order #:id is booked with :name.', [
            'id' => $order->getKey(),
            'name' => $courier->name,
        ]));
    }

    public function storeTracking(StoreOrderTrackingRequest $request, Order $order): RedirectResponse
    {
        $shipment = $order->shipment;

        abort_if($shipment === null || $shipment->isBooked(), 404);

        $trackingId = (string) $request->validated('tracking_id');

        $shipment->update([
            'tracking_id' => $trackingId,
            'state' => OrderShipment::STATE_MANUAL,
            'last_error' => null,
            'submitted_at' => now(),
        ]);

        return back()->with('status', __('Order #:id is recorded with tracking id :tracking.', [
            'id' => $order->getKey(),
            'tracking' => $trackingId,
        ]));
    }

    public function removeShipment(Order $order): RedirectResponse
    {
        $shipment = $order->shipment;

        if ($shipment === null) {
            return back()->with('error', __('This order has no courier record to remove.'));
        }

        $name = $shipment->courier?->name;
        $shipment->delete();

        return back()->with('status', __('Order #:id is free to book again. :name still holds the parcel, if one was made.', [
            'id' => $order->getKey(),
            'name' => $name,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(StoreOrderRequest $request): array
    {
        return [
            ...$request->safe()->only(['name', 'phone', 'address', 'status', 'note']),
            'delivery_charge' => $request->input('delivery_charge') ?? 0,
            'discount_type' => $request->input('discount_type'),
            'discount_value' => $request->input('discount_value') ?? 0,
            'paid' => $request->input('paid') ?? 0,
            'items' => (array) $request->input('items', []),
        ];
    }

    private function book(StoreOrderRequest $request, Order $order): ?OrderShipment
    {
        return $this->orderService->bookShipment(
            $order,
            $request->integer('courier_id') ?: null,
            [
                'city' => $request->integer('recipient_city') ?: null,
                'zone' => $request->integer('recipient_zone') ?: null,
                'area' => $request->integer('recipient_area') ?: null,
            ],
            $request->string('tracking_id')->value() ?: null,
        );
    }

    /**
     * @return array<string, string>
     */
    private function courierFlash(?OrderShipment $shipment): array
    {
        if ($shipment?->needsAction()) {
            return ['error' => __('The courier did not take this order. Retry it from the order, or add the tracking id by hand.')];
        }

        return [];
    }

    private function matchSearch(Builder $query, string $search): void
    {
        $query->where('name', 'like', "%{$search}%");

        $digits = Customer::normalizePhone($search);

        if ($digits !== '') {
            $query->orWhere('phone', 'like', "%{$digits}%");
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function queryFor(array $filters): array
    {
        $query = [
            'status' => $filters['status'],
            'search' => $filters['search'],
            'from' => $filters['from'],
            'to' => $filters['to'],
            'sort' => $filters['sort'] === 'desc' ? null : $filters['sort'],
            'per_page' => $filters['per_page'] === self::ORDERS_PER_PAGE ? null : $filters['per_page'],
        ];

        return array_filter($query, fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @param  EloquentCollection<int, Order>  $orders
     * @return array<int, HtmlString>
     */
    private function orderBarcodes(EloquentCollection $orders): array
    {
        $generator = new BarcodeGeneratorSVG;
        $barcodes = [];

        foreach ($orders as $order) {
            $barcodes[$order->getKey()] = new HtmlString(
                $generator->getBarcode((string) $order->getKey(), $generator::TYPE_CODE_128, 2, 60),
            );
        }

        return $barcodes;
    }

    /**
     * @return EloquentCollection<int, Order>
     */
    private function ordersToPrint(Request $request): EloquentCollection
    {
        $ids = array_filter(
            (array) $request->query('ids', []),
            fn (mixed $id): bool => is_numeric($id),
        );

        if ($ids === []) {
            return new EloquentCollection;
        }

        $orders = Order::query()
            ->with(['items', 'shipment.courier'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        if ($orders->isNotEmpty()) {
            Order::query()->whereIn('id', $orders->pluck('id'))->update(['printed' => true]);
        }

        return $orders;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, ?Order $order = null): array
    {
        $filters = $this->filters($request);
        $tree = Category::tree();
        $customer = $order?->customer ?? Customer::findByPhone(old('phone'));

        return [
            'title' => __('New order'),
            'order' => $order,
            'products' => $this->productQuery($filters)->paginate(self::PRODUCTS_PER_PAGE),
            'categories' => $tree->where('depth', 1)->values(),
            'subcategories' => $tree->where('depth', 2)->values(),
            'subsubcategories' => $tree->where('depth', 3)->values(),
            'filters' => $filters,
            'statuses' => Order::statuses(),
            'discountTypes' => Order::discountTypes(),
            'couriers' => Courier::query()->active()->orderBy('name')->get(),
            'shipment' => $order?->shipment,
            'customer' => $customer,
            'addresses' => $customer?->previousAddresses() ?? collect(),
            'lines' => $this->formLines($order),
            'action' => $order === null
                ? route('admin.orders.store')
                : route('admin.orders.update', $order),
            'method' => $order === null ? 'POST' : 'PUT',
            'submitLabel' => $order === null ? __('Create order') : __('Save order'),
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    private function formLines(?Order $order): array
    {
        $reposted = $this->orderService->resolveLines((array) old('items', []), $order);

        if ($reposted !== [] || $order === null) {
            return $reposted;
        }

        return $order->items
            ->values()
            ->mapWithKeys(fn (OrderItem $item, int $index): array => [
                $index => [
                    'id' => $item->getKey(),
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'name' => $item->name,
                    'variant_name' => $item->variant_name,
                    'sku' => $item->sku,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'total' => $item->total,
                ],
            ])
            ->all();
    }

    /**
     * @return array{status: string|null, search: string, from: string|null, to: string|null, sort: string, per_page: int}
     */
    private function listFilters(Request $request): array
    {
        $status = (string) $request->query('status', '');
        $perPage = (int) $request->query('per_page', self::ORDERS_PER_PAGE);

        return [
            'status' => in_array($status, Order::statuses(), true) ? $status : null,
            'search' => trim((string) $request->query('search', '')),
            'from' => $this->isoDate((string) $request->query('from', '')),
            'to' => $this->isoDate((string) $request->query('to', '')),
            'sort' => $request->query('sort') === 'oldest' ? 'asc' : 'desc',
            'per_page' => in_array($perPage, self::ORDERS_PER_PAGE_OPTIONS, true)
                ? $perPage
                : self::ORDERS_PER_PAGE,
        ];
    }

    private function isoDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date === false ? null : $date->format('Y-m-d');
    }

    private function productQuery(array $filters): Builder
    {
        return Product::query()
            ->with(['images', 'variants', 'category.parent.parent'])
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('sku', 'like', "%{$filters['search']}%"),
            ))
            ->when($filters['scope'] !== null, fn (Builder $query) => $query->whereIn(
                'category_id',
                $this->categoryScope($filters['scope']),
            ))
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * @return array{search: string, category: int|null, subcategory: int|null, subsubcategory: int|null, scope: int|null}
     */
    private function filters(Request $request): array
    {
        $category = (int) $request->query('category') ?: null;
        $subcategory = (int) $request->query('subcategory') ?: null;
        $subsubcategory = (int) $request->query('subsubcategory') ?: null;

        return [
            'search' => trim((string) $request->query('search', '')),
            'category' => $category,
            'subcategory' => $subcategory,
            'subsubcategory' => $subsubcategory,
            'scope' => $subsubcategory ?? $subcategory ?? $category,
        ];
    }

    /**
     * @return list<int>
     */
    private function categoryScope(int $categoryId): array
    {
        $category = Category::query()->find($categoryId);

        return $category === null
            ? [$categoryId]
            : [$category->getKey(), ...$category->descendantIds()];
    }
}
