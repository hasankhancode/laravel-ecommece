<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Models\TrackingIntegration;
use Illuminate\Http\JsonResponse;

class TrackingIntegrationController extends ApiController
{
    use SerializesAdminData;

    public function index(): JsonResponse
    {
        $integrations = TrackingIntegration::query()->orderBy('platform')->orderBy('name')->get();

        return $this->ok(
            $integrations->map(fn (TrackingIntegration $integration): array => $this->trackingData($integration))->values()->all(),
        );
    }

    public function toggle(TrackingIntegration $trackingIntegration): JsonResponse
    {
        $trackingIntegration->update(['active' => ! $trackingIntegration->isActive()]);

        return $this->ok($this->trackingData($trackingIntegration->refresh()));
    }

    public function destroy(TrackingIntegration $trackingIntegration): JsonResponse
    {
        $trackingIntegration->delete();

        return $this->message(__('Tracking integration deleted.'));
    }
}
