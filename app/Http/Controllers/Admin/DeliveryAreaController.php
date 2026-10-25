<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeliveryArea\StoreDeliveryAreaRequest;
use App\Http\Requests\Admin\DeliveryArea\UpdateDeliveryAreaRequest;
use App\Models\DeliveryArea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryAreaController extends Controller
{
    /**
     * How many areas the list shows at a time.
     */
    private const int AREAS_PER_PAGE = 20;

    /**
     * What delivery costs, by area, in the order the shop put them.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $areas = DeliveryArea::query()
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->ordered()
            ->paginate(self::AREAS_PER_PAGE)
            ->withQueryString();

        return view('admin.settings.delivery-areas.index', [
            'areas' => $areas,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for a new area.
     */
    public function create(): View
    {
        return view('admin.settings.delivery-areas.create', [
            'area' => null,
            'action' => route('admin.settings.delivery-areas.store'),
            'method' => 'POST',
            'submitLabel' => __('Add delivery charge'),
        ]);
    }

    /**
     * Store a new area.
     */
    public function store(StoreDeliveryAreaRequest $request): RedirectResponse
    {
        $area = DeliveryArea::query()->create(
            $request->safe()->only(['name', 'charge', 'description', 'sort_order', 'status']),
        );

        return redirect()
            ->route('admin.settings.delivery-areas.index')
            ->with('status', __(':name added.', ['name' => $area->name]));
    }

    /**
     * Show the form for an existing area.
     */
    public function edit(DeliveryArea $deliveryArea): View
    {
        return view('admin.settings.delivery-areas.edit', [
            'area' => $deliveryArea,
            'action' => route('admin.settings.delivery-areas.update', $deliveryArea),
            'method' => 'PUT',
            'submitLabel' => __('Save delivery charge'),
        ]);
    }

    /**
     * Update an existing area.
     */
    public function update(UpdateDeliveryAreaRequest $request, DeliveryArea $deliveryArea): RedirectResponse
    {
        $deliveryArea->update(
            $request->safe()->only(['name', 'charge', 'description', 'sort_order', 'status']),
        );

        return redirect()
            ->route('admin.settings.delivery-areas.index')
            ->with('status', __(':name updated.', ['name' => $deliveryArea->name]));
    }

    /**
     * Switch an area on or off, from the list, without opening its form.
     */
    public function toggle(DeliveryArea $deliveryArea): RedirectResponse
    {
        $deliveryArea->update([
            'status' => $deliveryArea->isActive()
                ? DeliveryArea::STATUS_INACTIVE
                : DeliveryArea::STATUS_ACTIVE,
        ]);

        return back()->with('status', $deliveryArea->isActive()
            ? __(':name is on.', ['name' => $deliveryArea->name])
            : __(':name is off.', ['name' => $deliveryArea->name]));
    }

    /**
     * Delete an area. Nothing else points at it, so the row simply goes.
     */
    public function destroy(DeliveryArea $deliveryArea): RedirectResponse
    {
        $name = $deliveryArea->name;

        $deliveryArea->delete();

        return redirect()
            ->route('admin.settings.delivery-areas.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }
}
