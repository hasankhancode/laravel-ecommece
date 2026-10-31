<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Requests\Admin\Courier\CourierConfigurationRequest;
use App\Http\Requests\Admin\Courier\StoreCourierRequest;
use App\Http\Requests\Admin\Courier\UpdateCourierRequest;
use App\Models\Courier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CourierController extends ApiController
{
    use StoresImages;

    private const string DIRECTORY = 'couriers';

    private const int LOGO_MAX_WIDTH = 480;

    private const int LOGO_MAX_HEIGHT = 240;

    private const int IMAGE_QUALITY = 85;

    public function index(): JsonResponse
    {
        $couriers = Courier::query()->orderBy('name')->get();

        return $this->ok($couriers->map(fn (Courier $courier): array => $this->courierData($courier))->values()->all());
    }

    public function store(StoreCourierRequest $request): JsonResponse
    {
        $courier = Courier::query()->create([
            'name' => $request->string('name')->value(),
            'slug' => $this->slug($request->string('name')->value()),
            'driver' => Courier::DRIVER_MANUAL,
            'is_static' => false,
            'active' => $request->boolean('active'),
            'logo_path' => $request->hasFile('logo')
                ? $this->storeLogo($request, null)
                : null,
        ]);

        return $this->ok($this->courierData($courier), ['created' => true]);
    }

    public function update(UpdateCourierRequest $request, Courier $courier): JsonResponse
    {
        abort_if($courier->is_static, 403);

        $attributes = [
            'name' => $request->string('name')->value(),
            'slug' => $this->slug($request->string('name')->value(), $courier),
            'active' => $request->boolean('active'),
        ];

        if ($request->hasFile('logo')) {
            $attributes['logo_path'] = $this->storeLogo($request, $courier->logo_path);
        }

        $courier->update($attributes);

        return $this->ok($this->courierData($courier->refresh()));
    }

    public function toggle(Courier $courier): JsonResponse
    {
        if (! $courier->active && $courier->is_static && ! $courier->isConfigured()) {
            return $this->message(__('Fill in :name\'s API details before switching it on.', ['name' => $courier->name]), 422);
        }

        $courier->update(['active' => ! $courier->active]);

        return $this->ok($this->courierData($courier->refresh()));
    }

    public function configure(CourierConfigurationRequest $request, Courier $courier): JsonResponse
    {
        abort_unless($courier->is_static, 404);

        $steadfast = $courier->isSteadfast();

        $courier->update([
            'api_base_url' => rtrim($request->string('api_base_url')->value(), '/'),
            'client_id' => $request->string('client_id')->value(),
            'client_secret' => $this->secret($request, $courier, 'client_secret'),
            'username' => $steadfast ? null : $request->string('username')->value(),
            'password' => $steadfast ? null : $this->secret($request, $courier, 'password'),
            'store_id' => $steadfast ? null : (string) $request->input('store_id'),
            'default_weight' => $steadfast ? $courier->default_weight : $request->input('default_weight'),
            'active' => $request->boolean('active'),
        ]);

        return $this->ok($this->courierData($courier->refresh()));
    }

    public function destroy(Courier $courier): JsonResponse
    {
        abort_if($courier->is_static, 403);

        if ($courier->shipments()->exists()) {
            return $this->message(__(':name has orders booked through it, so it stays.', ['name' => $courier->name]), 422);
        }

        $this->deleteImage($courier->logo_path);
        $courier->delete();

        return $this->message(__('Courier deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function courierData(Courier $courier): array
    {
        return [
            'id' => $courier->getKey(),
            'name' => $courier->name,
            'slug' => $courier->slug,
            'driver' => $courier->driver,
            'logo_url' => $courier->logoUrl() !== null ? url($courier->logoUrl()) : null,
            'active' => (bool) $courier->active,
            'is_static' => (bool) $courier->is_static,
            'is_configured' => $courier->isConfigured(),
            'api_base_url' => $courier->api_base_url,
            'client_id' => $courier->client_id,
            'username' => $courier->username,
            'store_id' => $courier->store_id,
            'default_weight' => (float) $courier->default_weight,
            'has_client_secret' => filled($courier->client_secret),
            'has_password' => filled($courier->password),
        ];
    }

    private function secret(CourierConfigurationRequest $request, Courier $courier, string $field): ?string
    {
        if ($request->boolean('remove_'.$field)) {
            return null;
        }

        $typed = $request->input($field);

        return filled($typed) ? (string) $typed : $courier->{$field};
    }

    private function storeLogo(Request $request, ?string $previous): string
    {
        return $this->storeImage(
            $request->file('logo'),
            'logo',
            self::DIRECTORY,
            fn ($image) => $image->scale(self::LOGO_MAX_WIDTH, self::LOGO_MAX_HEIGHT),
            $previous,
            quality: self::IMAGE_QUALITY,
        );
    }

    private function slug(string $name, ?Courier $courier = null): string
    {
        $base = Str::slug($name) ?: 'courier';
        $slug = $base;
        $suffix = 2;

        while (Courier::query()
            ->where('slug', $slug)
            ->when($courier !== null, fn ($query) => $query->whereKeyNot($courier->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
