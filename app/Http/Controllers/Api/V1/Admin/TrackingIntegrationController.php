<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\Tracking\StoreTrackingIntegrationRequest;
use App\Http\Requests\Admin\Tracking\UpdateTrackingIntegrationRequest;
use App\Models\TrackingIntegration;
use Illuminate\Foundation\Http\FormRequest;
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

    public function store(StoreTrackingIntegrationRequest $request): JsonResponse
    {
        $integration = TrackingIntegration::query()->create($this->attributes($request));

        return $this->ok($this->trackingData($integration), ['created' => true]);
    }

    public function update(UpdateTrackingIntegrationRequest $request, TrackingIntegration $trackingIntegration): JsonResponse
    {
        $trackingIntegration->update($this->attributes($request, $trackingIntegration));

        return $this->ok($this->trackingData($trackingIntegration->refresh()));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(FormRequest $request, ?TrackingIntegration $integration = null): array
    {
        $serverSide = in_array(
            $request->string('platform')->value(),
            TrackingIntegration::serverSidePlatforms(),
            true,
        );

        return [
            'platform' => $request->string('platform')->value(),
            'name' => $request->string('name')->value(),
            'identifier' => $request->string('identifier')->value(),
            'access_token' => $serverSide ? $this->token($request, $integration) : null,
            'test_event_code' => $serverSide ? $request->input('test_event_code') : null,
            'server_side' => $serverSide && $request->boolean('server_side'),
            'active' => $request->boolean('active'),
        ];
    }

    private function token(FormRequest $request, ?TrackingIntegration $integration): ?string
    {
        if ($request->boolean('remove_token')) {
            return null;
        }

        $token = $request->input('access_token');

        return filled($token) ? (string) $token : $integration?->access_token;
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
