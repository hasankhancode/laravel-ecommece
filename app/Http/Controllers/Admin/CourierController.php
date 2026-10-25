<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Courier\CourierConfigurationRequest;
use App\Http\Requests\Admin\Courier\StoreCourierRequest;
use App\Http\Requests\Admin\Courier\UpdateCourierRequest;
use App\Models\Courier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CourierController extends Controller
{
    use StoresImages;

    /**
     * Where a courier's uploaded mark is stored.
     */
    public const string DIRECTORY = 'couriers';

    /**
     * The box a logo is scaled to fit, its aspect kept.
     */
    private const int LOGO_MAX_WIDTH = 480;

    private const int LOGO_MAX_HEIGHT = 240;

    private const int IMAGE_QUALITY = 85;

    /**
     * The couriers the application books through first, then the shop's own by name.
     */
    public function index(): View
    {
        return view('admin.settings.couriers.index', [
            'couriers' => Courier::query()
                ->orderByDesc('is_static')
                ->orderBy('name')
                ->get(),
            'active' => Courier::query()->active()->count(),
        ]);
    }

    /**
     * The form for a courier the shop adds.
     */
    public function create(): View
    {
        return view('admin.settings.couriers.create', [
            'courier' => null,
            'action' => route('admin.settings.couriers.store'),
            'method' => 'POST',
            'submitLabel' => __('Add courier'),
        ]);
    }

    /**
     * Store a courier the shop books by hand.
     */
    public function store(StoreCourierRequest $request): RedirectResponse
    {
        $courier = Courier::query()->create([
            'name' => $request->string('name')->value(),
            'slug' => $this->slug($request->string('name')->value()),
            'driver' => Courier::DRIVER_MANUAL,
            'is_static' => false,
            'active' => $request->boolean('active'),
            'logo_path' => $request->hasFile('logo')
                ? $this->storeImage(
                    $request->file('logo'),
                    'logo',
                    self::DIRECTORY,
                    fn ($image) => $image->scale(self::LOGO_MAX_WIDTH, self::LOGO_MAX_HEIGHT),
                    quality: self::IMAGE_QUALITY,
                )
                : null,
        ]);

        return redirect()
            ->route('admin.settings.couriers.index')
            ->with('status', __(':name added.', ['name' => $courier->name]));
    }

    /**
     * The form for a courier the shop added.
     *
     * A static courier's name and mark belong to the application, so its form is the
     * configuration page, not this one.
     */
    public function edit(Courier $courier): View
    {
        abort_if($courier->is_static, 403);

        return view('admin.settings.couriers.edit', [
            'courier' => $courier,
            'action' => route('admin.settings.couriers.update', $courier),
            'method' => 'PUT',
            'submitLabel' => __('Save courier'),
        ]);
    }

    /**
     * Save a courier the shop added.
     */
    public function update(UpdateCourierRequest $request, Courier $courier): RedirectResponse
    {
        abort_if($courier->is_static, 403);

        $attributes = [
            'name' => $request->string('name')->value(),
            'slug' => $this->slug($request->string('name')->value(), $courier),
            'active' => $request->boolean('active'),
        ];

        if ($request->hasFile('logo')) {
            $attributes['logo_path'] = $this->storeImage(
                $request->file('logo'),
                'logo',
                self::DIRECTORY,
                fn ($image) => $image->scale(self::LOGO_MAX_WIDTH, self::LOGO_MAX_HEIGHT),
                $courier->logo_path,
                quality: self::IMAGE_QUALITY,
            );
        }

        $courier->update($attributes);

        return redirect()
            ->route('admin.settings.couriers.index')
            ->with('status', __(':name updated.', ['name' => $courier->name]));
    }

    /**
     * Bin a courier the shop added. A static one is the application's, and one that has
     * parcels booked against it is history, not a row to remove.
     */
    public function destroy(Courier $courier): RedirectResponse
    {
        abort_if($courier->is_static, 403);

        if ($courier->shipments()->exists()) {
            return back()->with('error', __(':name has orders booked through it, so it stays.', [
                'name' => $courier->name,
            ]));
        }

        $name = $courier->name;

        $this->deleteImage($courier->logo_path);
        $courier->delete();

        return redirect()
            ->route('admin.settings.couriers.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }

    /**
     * Switch a courier on or off. A static courier with no credentials cannot come on:
     * there is nothing behind the switch yet.
     */
    public function toggle(Courier $courier): RedirectResponse
    {
        if (! $courier->active && $courier->is_static && ! $courier->isConfigured()) {
            return back()->with('error', __('Fill in :name\'s API details before switching it on.', [
                'name' => $courier->name,
            ]));
        }

        $courier->update(['active' => ! $courier->active]);

        return back()->with('status', $courier->active
            ? __(':name is on.', ['name' => $courier->name])
            : __(':name is off.', ['name' => $courier->name]));
    }

    /**
     * The credentials page for a static courier.
     */
    public function configure(Courier $courier): View
    {
        abort_unless($courier->is_static, 404);

        return view('admin.settings.couriers.configure', [
            'courier' => $courier,
            'action' => route('admin.settings.couriers.configure.update', $courier),
            'method' => 'PUT',
            'submitLabel' => __('Save configuration'),
        ]);
    }

    /**
     * Save a static courier's credentials. A secret left blank keeps the stored one; the
     * remove switch clears it.
     */
    public function saveConfiguration(CourierConfigurationRequest $request, Courier $courier): RedirectResponse
    {
        abort_unless($courier->is_static, 404);

        $steadfast = $courier->isSteadfast();

        $courier->update([
            'api_base_url' => rtrim($request->string('api_base_url')->value(), '/'),
            'client_id' => $request->string('client_id')->value(),
            'client_secret' => $this->secret($request, $courier, 'client_secret'),
            // Steadfast books from its keys alone: a merchant login, a store id and a parcel
            // weight are Pathao's, and leaving them behind would only confuse the next reader.
            'username' => $steadfast ? null : $request->string('username')->value(),
            'password' => $steadfast ? null : $this->secret($request, $courier, 'password'),
            'store_id' => $steadfast ? null : (string) $request->input('store_id'),
            'default_weight' => $steadfast ? $courier->default_weight : $request->input('default_weight'),
            'active' => $request->boolean('active'),
        ]);

        return redirect()
            ->route('admin.settings.couriers.index')
            ->with('status', __(':name configured.', ['name' => $courier->name]));
    }

    /**
     * The secret to store: the one just typed, the one already held when the field came
     * back blank, or nothing when the reader asked for it to go.
     */
    private function secret(FormRequest $request, Courier $courier, string $field): ?string
    {
        if ($request->boolean('remove_'.$field)) {
            return null;
        }

        $typed = $request->input($field);

        return filled($typed) ? (string) $typed : $courier->{$field};
    }

    /**
     * A slug for the new name, numbered when the plain one is taken.
     */
    private function slug(string $name, ?Courier $courier = null): string
    {
        $base = Str::slug($name) ?: 'courier';
        $slug = $base;
        $suffix = 2;

        while (
            Courier::query()
                ->where('slug', $slug)
                ->when($courier !== null, fn ($query) => $query->whereKeyNot($courier->getKey()))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
