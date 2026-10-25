<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Tracking\StoreTrackingIntegrationRequest;
use App\Http\Requests\Admin\Tracking\UpdateTrackingIntegrationRequest;
use App\Models\TrackingIntegration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrackingIntegrationController extends Controller
{
    /**
     * How many integrations the list shows at a time.
     */
    private const int INTEGRATIONS_PER_PAGE = 20;

    /**
     * The tracking integrations, under the numbers the shop asks about first: how many are
     * live, and how many there are for each platform that carries a pixel.
     */
    public function index(): View
    {
        $integrations = TrackingIntegration::query()
            ->orderBy('platform')
            ->orderBy('name')
            ->paginate(self::INTEGRATIONS_PER_PAGE)
            ->withQueryString();

        return view('admin.settings.tracking.index', [
            'integrations' => $integrations,
            'totalActive' => TrackingIntegration::query()->active()->count(),
            'facebook' => TrackingIntegration::query()->ofPlatform(TrackingIntegration::PLATFORM_FACEBOOK)->count(),
            'analytics' => TrackingIntegration::query()->ofPlatform(TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS)->count(),
            'tiktok' => TrackingIntegration::query()->ofPlatform(TrackingIntegration::PLATFORM_TIKTOK)->count(),
        ]);
    }

    /**
     * The form for a new integration.
     */
    public function create(): View
    {
        return view('admin.settings.tracking.create', [
            'integration' => null,
            'action' => route('admin.settings.tracking.store'),
            'method' => 'POST',
            'submitLabel' => __('Create integration'),
        ]);
    }

    /**
     * Store a new integration.
     */
    public function store(StoreTrackingIntegrationRequest $request): RedirectResponse
    {
        $integration = TrackingIntegration::query()->create($this->attributes($request));

        return redirect()
            ->route('admin.settings.tracking.index')
            ->with('status', __(':name created.', ['name' => $integration->name]));
    }

    /**
     * The form for an existing integration.
     */
    public function edit(TrackingIntegration $trackingIntegration): View
    {
        return view('admin.settings.tracking.edit', [
            'integration' => $trackingIntegration,
            'action' => route('admin.settings.tracking.update', $trackingIntegration),
            'method' => 'PUT',
            'submitLabel' => __('Save integration'),
        ]);
    }

    /**
     * Save an existing integration.
     */
    public function update(UpdateTrackingIntegrationRequest $request, TrackingIntegration $trackingIntegration): RedirectResponse
    {
        $trackingIntegration->update($this->attributes($request, $trackingIntegration));

        return redirect()
            ->route('admin.settings.tracking.index')
            ->with('status', __(':name updated.', ['name' => $trackingIntegration->name]));
    }

    /**
     * The integration's own columns, with everything the chosen platform cannot hold
     * cleared. The two Google platforms report from the browser, so a token and a test
     * event code left behind by a change of platform are dropped rather than kept: a
     * credential nobody can see is one nobody can take away.
     *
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

    /**
     * The credential to store: the one just typed, the one already held when the field came
     * back blank, or nothing at all when the reader asked for it to go.
     */
    private function token(FormRequest $request, ?TrackingIntegration $integration): ?string
    {
        if ($request->boolean('remove_token')) {
            return null;
        }

        $token = $request->input('access_token');

        return filled($token) ? (string) $token : $integration?->access_token;
    }

    /**
     * Switch an integration on or off, from the list, without opening its form.
     */
    public function toggle(TrackingIntegration $trackingIntegration): RedirectResponse
    {
        $trackingIntegration->update(['active' => ! $trackingIntegration->isActive()]);

        return back()->with('status', $trackingIntegration->isActive()
            ? __(':name is on.', ['name' => $trackingIntegration->name])
            : __(':name is off.', ['name' => $trackingIntegration->name]));
    }

    /**
     * Delete an integration. Nothing else points at the row, so it goes on its own.
     */
    public function destroy(TrackingIntegration $trackingIntegration): RedirectResponse
    {
        $name = $trackingIntegration->name;

        $trackingIntegration->delete();

        return redirect()
            ->route('admin.settings.tracking.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }
}
