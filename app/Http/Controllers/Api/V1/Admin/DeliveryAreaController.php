<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\DeliveryArea\StoreDeliveryAreaRequest;
use App\Http\Requests\Admin\DeliveryArea\UpdateDeliveryAreaRequest;
use App\Models\DeliveryArea;
use Illuminate\Http\JsonResponse;

class DeliveryAreaController extends ApiController
{
    use SerializesAdminData;

    public function index(): JsonResponse
    {
        $areas = DeliveryArea::query()->ordered()->get();

        return $this->ok($areas->map(fn (DeliveryArea $area): array => $this->deliveryAreaData($area))->values()->all());
    }

    public function store(StoreDeliveryAreaRequest $request): JsonResponse
    {
        $area = DeliveryArea::query()->create($request->validated());

        return $this->ok($this->deliveryAreaData($area), ['created' => true]);
    }

    public function update(UpdateDeliveryAreaRequest $request, DeliveryArea $deliveryArea): JsonResponse
    {
        $deliveryArea->update($request->validated());

        return $this->ok($this->deliveryAreaData($deliveryArea->refresh()));
    }

    public function toggle(DeliveryArea $deliveryArea): JsonResponse
    {
        $deliveryArea->update([
            'status' => $deliveryArea->status === DeliveryArea::STATUS_ACTIVE
                ? DeliveryArea::STATUS_INACTIVE
                : DeliveryArea::STATUS_ACTIVE,
        ]);

        return $this->ok($this->deliveryAreaData($deliveryArea->refresh()));
    }

    public function destroy(DeliveryArea $deliveryArea): JsonResponse
    {
        $deliveryArea->delete();

        return $this->message(__('Delivery area deleted.'));
    }
}
