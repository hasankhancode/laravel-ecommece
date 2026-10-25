<?php

namespace App\Http\Controllers\Admin;

use App\Couriers\ShipmentBooker;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Order\StoreOrderRequest;
use App\Models\Category;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderShipment;
use App\Models\Product;
use App\Models\Setting;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class OrderController extends Controller
{
    /**
     * How many products the picker asks for at a time.
     */
    private const int PRODUCTS_PER_PAGE = 12;

    /**
     * How many orders the list shows at a time.
     */
    private const int ORDERS_PER_PAGE = 20;

    /**
     * The page sizes the list offers. Anything else in the URL falls back to the first.
     *
     * @var list<int>
     */
    private const array ORDERS_PER_PAGE_OPTIONS = [20, 50, 100, 200];

    /**
     * The most orders one bulk action will touch: a page of the list, with room to spare.
     */
    private const int BULK_LIMIT = 500;

    /**
     * The order list: what came in, what it is worth, and what is still owed.
     */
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
            'counts' => $this->statusCounts(),
            'query' => $this->queryFor($filters),
            'statusQuery' => Arr::except($this->queryFor($filters), 'status'),
            'perPageOptions' => self::ORDERS_PER_PAGE_OPTIONS,
            'total' => Order::query()->count(),
        ]);
    }

    /**
     * One box finds a customer by their name or by their number, because the staff member
     * has one of the two in front of them and does not want to say which. The number is
     * matched on its digits, so any way of writing it finds the row.
     */
    private function matchSearch(Builder $query, string $search): void
    {
        $query->where('name', 'like', "%{$search}%");

        $digits = Customer::normalizePhone($search);

        if ($digits !== '') {
            $query->orWhere('phone', 'like', "%{$digits}%");
        }
    }

    /**
     * The counts beside the status tabs: how much of the shop's work sits in each state.
     *
     * @return array<string, int>
     */
    private function statusCounts(): array
    {
        return Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();
    }

    /**
     * The filters the list is narrowed by, as they are written back into a URL.
     *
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
     * The order form, for an order that does not exist yet.
     */
    public function create(Request $request): View
    {
        return view('admin.orders.create', $this->formData($request));
    }

    /**
     * The order form, for an order that does.
     */
    public function edit(Request $request, Order $order): View
    {
        return view('admin.orders.edit', [
            ...$this->formData($request, $order),
            'title' => __('Order #:id', ['id' => $order->getKey()]),
        ]);
    }

    /**
     * The picker's own endpoint: the next slice of the catalog as markup the page swaps
     * in, so filtering and scrolling never cost a page load. The form's own action still
     * works, which is what a browser with no script gets.
     */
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

    /**
     * Write the order, its lines and its first status step in one go. The customer is
     * found by the number the phone was typed as, and created when nobody holds it yet.
     */
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = DB::transaction(fn (): Order => $this->write($request));

        $shipment = $this->book($request, $order);

        return redirect()
            ->route('admin.orders.index')
            ->with('status', __('Order #:id created for :name.', [
                'id' => $order->getKey(),
                'name' => $order->name,
            ]))
            ->with($this->courierFlash($shipment));
    }

    /**
     * Save an order that already exists. Its lines are replaced by what the form now
     * holds, and a status that moved is written down as a step in the order's history.
     */
    public function update(StoreOrderRequest $request, Order $order): RedirectResponse
    {
        DB::transaction(function () use ($request, $order): void {
            $previousStatus = $order->status;

            $this->write($request, $order);

            if ($order->status !== $previousStatus) {
                $order->statusHistories()->create([
                    'admin_id' => auth('admin')->id(),
                    'from_status' => $previousStatus,
                    'to_status' => $order->status,
                ]);
            }
        });

        $shipment = $this->book($request, $order);

        return redirect()
            ->route('admin.orders.index')
            ->with('status', __('Order #:id updated.', ['id' => $order->getKey()]))
            ->with($this->courierFlash($shipment));
    }

    /**
     * Book the order with the courier the form named, after the order is safely written. A
     * courier that refuses is a fact about the parcel, not a reason to lose the order.
     */
    private function book(StoreOrderRequest $request, Order $order): ?OrderShipment
    {
        // A parcel has a courier once it is confirmed, and keeps it when it ships.
        if (! in_array($order->status, [Order::STATUS_CONFIRMED, Order::STATUS_SHIPPED], true)) {
            return null;
        }

        $courier = Courier::query()->find((int) $request->input('courier_id'));

        if ($courier === null) {
            return null;
        }

        $shipment = $order->shipment()->first();

        if ($shipment?->isBooked()) {
            return $shipment;
        }

        return app(ShipmentBooker::class)->book($order, $courier, [
            'city' => $request->integer('recipient_city') ?: null,
            'zone' => $request->integer('recipient_zone') ?: null,
            'area' => $request->integer('recipient_area') ?: null,
        ], $request->string('tracking_id')->value() ?: null);
    }

    /**
     * What the redirect says when the parcel did not land. The index wears the same fact in
     * red, but the person who just saved the order is looking at this line.
     *
     * @return array<string, string>
     */
    private function courierFlash(?OrderShipment $shipment): array
    {
        if ($shipment?->needsAction()) {
            return ['error' => __('The courier did not take this order. Retry it from the order, or add the tracking id by hand.')];
        }

        return [];
    }

    /**
     * Bin an order. The row is kept for 29 days before it is removed for good, so a
     * mistake is recoverable; the lines stay with it.
     */
    public function destroy(Order $order): RedirectResponse
    {
        $id = $order->getKey();

        $order->delete();

        return redirect()
            ->route('admin.orders.index')
            ->with('status', __('Order #:id deleted.', ['id' => $id]));
    }

    /**
     * Move a page of orders to one status, writing the step each one took. Orders already
     * there are left alone: a history full of rows that changed nothing is noise.
     */
    public function bulkStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::statuses())],
            'ids' => ['required', 'array', 'min:1', 'max:'.self::BULK_LIMIT],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => __('Tick at least one order first.'),
            'ids.max' => __('That is more orders than one page holds.'),
        ]);

        $status = (string) $validated['status'];

        $moved = DB::transaction(function () use ($validated, $status): int {
            $orders = Order::query()
                ->whereIn('id', $validated['ids'])
                ->where('status', '!=', $status)
                ->get();

            foreach ($orders as $order) {
                $previous = $order->status;

                $order->update(['status' => $status]);

                $order->statusHistories()->create([
                    'admin_id' => auth('admin')->id(),
                    'from_status' => $previous,
                    'to_status' => $status,
                ]);
            }

            return $orders->count();
        });

        return back()->with('status', trans_choice(
            '{0}Nothing moved: those orders already stood there.|{1}:count order moved to :status.|[2,*]:count orders moved to :status.',
            $moved,
            ['status' => Str::headline($status)],
        ));
    }

    /**
     * Bin a page of orders in one go. The rows are kept for 29 days, so it is recoverable —
     * and the button that sends it sits behind a confirmation that says so.
     */
    public function bulkDelete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.self::BULK_LIMIT],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => __('Tick at least one order first.'),
            'ids.max' => __('That is more orders than one page holds.'),
        ]);

        $deleted = DB::transaction(fn (): int => Order::query()->whereIn('id', $validated['ids'])->delete());

        return back()->with('status', trans_choice(
            '{1}:count order moved to the bin.|[2,*]:count orders moved to the bin.',
            $deleted,
            [],
        ));
    }

    /**
     * Add a line to an order's comment. This is the field the edit form writes, stamped so
     * a run of them reads as what happened and when.
     */
    public function comment(Request $request, Order $order): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        // A refused line sends the reader back to the box they were writing in, so the
        // order it belongs to travels with the errors.
        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('comment_order', $order->getKey());
        }

        $line = implode(' · ', array_filter([
            auth('admin')->user()?->name,
            now()->format('d M Y H:i'),
            trim((string) $request->string('comment')),
        ]));

        $order->update([
            'comments' => trim(((string) $order->comments)."\n".$line),
        ]);

        return back()->with('status', __('Comment added to order #:id.', ['id' => $order->getKey()]));
    }

    /**
     * Move one order to another status, recorded as a step the same way the edit form
     * records one, so the history reads the same whichever door was used.
     */
    public function changeStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::statuses())],
        ]);

        if ($validated['status'] !== $order->status) {
            $previous = $order->status;

            $order->update(['status' => $validated['status']]);

            $order->statusHistories()->create([
                'admin_id' => auth('admin')->id(),
                'from_status' => $previous,
                'to_status' => $order->status,
            ]);
        }

        return back()->with('status', __('Order #:id is now :status.', [
            'id' => $order->getKey(),
            'status' => $order->statusLabel(),
        ]));
    }

    /**
     * The invoice sheet for the orders the request names, two to an A4 page.
     */
    public function printInvoice(Request $request): View
    {
        return view('admin.orders.print.invoice', [
            'orders' => $this->ordersToPrint($request),
            'shop' => Setting::current(),
        ]);
    }

    /**
     * The label sheet: one 75 by 100mm sticker for each order the request names.
     */
    public function printSticker(Request $request): View
    {
        $orders = $this->ordersToPrint($request);

        return view('admin.orders.print.sticker', [
            'orders' => $orders,
            'shop' => Setting::current(),
            'barcodes' => $this->orderBarcodes($orders),
        ]);
    }

    /**
     * A barcode for each order, drawn into the page rather than fetched by script: the sheet
     * prints itself the moment it opens, and bars that arrive after that are bars the label
     * would never carry.
     *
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
     * Book a failed order again. A timed-out one needs the operator to say they looked at
     * the courier's panel first, because a second POST may book a second parcel.
     */
    public function retryShipment(Request $request, Order $order): RedirectResponse
    {
        $shipment = $order->shipment;

        abort_if($shipment === null || $shipment->isBooked(), 404);

        if ($shipment->state === OrderShipment::STATE_UNKNOWN && ! $request->boolean('checked')) {
            return back()->with('error', __('Check the courier panel first: a timed-out request may already have booked this parcel.'));
        }

        $courier = $shipment->courier;

        $result = app(ShipmentBooker::class)->book($order, $courier, [
            'city' => $shipment->city_id,
            'zone' => $shipment->zone_id,
            'area' => $shipment->area_id,
        ]);

        if ($result->needsAction()) {
            return back()->with('error', __('The courier still did not take it: :reason', [
                'reason' => (string) $result->last_error,
            ]));
        }

        return back()->with('status', __('Order #:id is booked with :name.', [
            'id' => $order->getKey(),
            'name' => $courier->name,
        ]));
    }

    /**
     * Settle a failed booking with the id the courier's own paperwork gave.
     */
    public function storeTracking(Request $request, Order $order): RedirectResponse
    {
        $shipment = $order->shipment;

        abort_if($shipment === null || $shipment->isBooked(), 404);

        $validated = $request->validate([
            'tracking_id' => ['required', 'string', 'max:64'],
        ], [
            'tracking_id.required' => __('Type the tracking id the courier gave you.'),
        ]);

        $shipment->update([
            'tracking_id' => $validated['tracking_id'],
            'state' => OrderShipment::STATE_MANUAL,
            'last_error' => null,
            'submitted_at' => now(),
        ]);

        return back()->with('status', __('Order #:id is recorded with tracking id :tracking.', [
            'id' => $order->getKey(),
            'tracking' => $validated['tracking_id'],
        ]));
    }

    /**
     * Forget the booking on this order so it can be made again — with this courier or
     * another. The parcel at the courier is not cancelled by this: the record here and the
     * parcel there are separate things, and the confirmation says so.
     */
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
     * The orders a print request asks for, oldest first, and the moment they are marked
     * printed. Printing is the page, so the page is what records it: opening the sheet is
     * the same act as printing it, and the browser's dialog opens by itself.
     *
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
     * Write the order the form describes and return it, creating the customer when the
     * number is new. The money is derived from the lines, so it is worked out once they
     * exist.
     */
    private function write(StoreOrderRequest $request, ?Order $order = null): Order
    {
        $customer = Customer::findByPhone($request->string('phone')->value())
            ?? Customer::query()->create([
                'name' => $request->string('name')->value(),
                'phone' => $request->string('phone')->value(),
            ]);

        $attributes = [
            ...$request->safe()->only(['name', 'phone', 'address', 'status', 'note']),
            'customer_id' => $customer->getKey(),
            'delivery_charge' => $request->input('delivery_charge') ?? 0,
            'discount_type' => $request->input('discount_type'),
            'discount_value' => $request->input('discount_value') ?? 0,
            'paid' => $request->input('paid') ?? 0,
        ];

        if ($order === null) {
            $order = Order::query()->create([...$attributes, 'admin_id' => auth('admin')->id()]);
        } else {
            $order->update($attributes);
        }

        /* A line has no children and the form sends what the order holds now rather than a
           diff, so the lines are replaced wholesale. They are read off the order before
           they go, because a line whose product left the catalog is kept from what it
           already says rather than from the catalog. */
        $lines = $this->resolveLines((array) $request->input('items', []), $order);

        $order->items()->delete();

        foreach ($lines as $line) {
            // The row is written fresh: the id a kept line was named by does not travel to
            // it, it only says which line of the order the row was holding.
            $order->items()->create(Arr::except($line, 'id'));
        }

        $order->refreshTotals();

        if ($order->wasRecentlyCreated) {
            $order->statusHistories()->create([
                'admin_id' => auth('admin')->id(),
                'from_status' => null,
                'to_status' => $order->status,
            ]);
        }

        return $order;
    }

    /**
     * Everything the order form needs, whether it is writing a new order or an existing
     * one. The catalog picker is on both: an order taken over the phone is often added to.
     *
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
     * The lines the form opens with: what the user sent when a save was refused, and
     * otherwise what the order already holds.
     *
     * @return array<int|string, array<string, mixed>>
     */
    private function formLines(?Order $order): array
    {
        $reposted = $this->resolveLines((array) old('items', []), $order);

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
     * The filters the list is narrowed by. Dates are whole days, because that is how
     * staff talk about an order: "everything from Tuesday" includes Tuesday.
     *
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
            // A page size the list does not offer is not a request to widen it.
            'per_page' => in_array($perPage, self::ORDERS_PER_PAGE_OPTIONS, true)
                ? $perPage
                : self::ORDERS_PER_PAGE,
        ];
    }

    /**
     * The date a URL carries, or null when it is missing or is not a date.
     */
    private function isoDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date === false ? null : $date->format('Y-m-d');
    }

    /**
     * The catalog the picker lists, narrowed by the filters in the URL. A filter on a
     * category covers everything under it, so picking a category finds its sub
     * categories' products too.
     *
     * @param  array<string, mixed>  $filters
     */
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
     * The filters the picker is narrowed by. All three levels of the tree are read, and
     * the narrowest one that was picked wins: a sub sub category already sits inside its
     * parent, so narrowing by both would only repeat the same rows.
     *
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
     * The category picked, plus every category under it.
     *
     * @return list<int>
     */
    private function categoryScope(int $categoryId): array
    {
        $category = Category::query()->find($categoryId);

        return $category === null
            ? [$categoryId]
            : [$category->getKey(), ...$category->descendantIds()];
    }

    /**
     * Turn the ids the form sent into the lines the order stores. The name, the sku and
     * the price are read from the catalog, never from the form: what a line is worth is
     * the shop's number, not one a request can write.
     *
     * A line whose product has since left the catalog cannot be read from it, so it keeps
     * what the order already wrote down. A product removed today must not rewrite what was
     * sold yesterday, and a note added today must not cost the order its history.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @param  Order|null  $order  The order whose stored lines a row may point back at.
     * @return array<int|string, array<string, mixed>>
     */
    private function resolveLines(array $rows, ?Order $order = null): array
    {
        if ($rows === []) {
            return [];
        }

        $products = Product::query()
            ->with('variants')
            ->whereKey(collect($rows)->pluck('product_id')->filter()->all())
            ->get()
            ->keyBy('id');

        $stored = $order === null
            ? collect()
            : $order->items->keyBy(fn (OrderItem $item): int => $item->getKey());

        $resolved = [];

        foreach ($rows as $index => $row) {
            $product = $products->get((int) ($row['product_id'] ?? 0));

            if ($product !== null) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $variant = $variantId === 0
                    ? null
                    : $product->variants->firstWhere('id', $variantId);

                if ($variantId !== 0 && $variant === null) {
                    continue;
                }

                $unitPrice = $variant?->sellingPrice() ?? $product->price;
                $quantity = max((int) ($row['quantity'] ?? 1), 1);

                $resolved[$index] = [
                    'product_id' => $product->getKey(),
                    'variant_id' => $variant?->getKey(),
                    'name' => $product->name,
                    'variant_name' => $variant?->label(),
                    'sku' => $variant?->sku ?? $product->sku,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'total' => $this->lineTotal($unitPrice, $quantity),
                ];

                continue;
            }

            $line = $stored->get((int) ($row['id'] ?? 0));

            if ($line === null) {
                continue;
            }

            $quantity = max((int) ($row['quantity'] ?? 1), 1);

            $resolved[$index] = [
                'id' => $line->getKey(),
                'product_id' => $line->product_id,
                'variant_id' => $line->variant_id,
                'name' => $line->name,
                'variant_name' => $line->variant_name,
                'sku' => $line->sku,
                'unit_price' => $line->unit_price,
                'quantity' => $quantity,
                'total' => $this->lineTotal((string) $line->unit_price, $quantity),
            ];
        }

        return $resolved;
    }

    /**
     * What a line is worth, worked out in minor units so no float drift creeps in.
     */
    private function lineTotal(string $unitPrice, int $quantity): string
    {
        return number_format((int) round((float) $unitPrice * 100) * $quantity / 100, 2, '.', '');
    }
}
