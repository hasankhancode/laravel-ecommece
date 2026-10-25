<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Role;
use App\Models\Slider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SliderControllerTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create(['name' => 'Ayesha Rahman']);

        $this->admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($this->admin, 'admin');
    }

    public function test_the_list_runs_the_slides_in_position_order(): void
    {
        Slider::factory()->create(['link' => '/second', 'position' => 2]);
        Slider::factory()->create(['link' => '/first', 'position' => 1]);

        $this->get(route('admin.sliders.index'))
            ->assertOk()
            ->assertSeeInOrder(['/first', '/second']);
    }

    public function test_a_slide_is_created_with_a_cropped_banner_and_a_thumbnail(): void
    {
        Storage::fake('public');

        $this->post(route('admin.sliders.store'), [
            'image' => UploadedFile::fake()->image('banner.png', 2400, 800),
            'image_mobile' => UploadedFile::fake()->image('mobile.png', 900, 900),
            'link' => '/category/phones',
            'status' => Slider::STATUS_ACTIVE,
            'position' => 2,
        ])->assertRedirect(route('admin.sliders.index'));

        $slider = Slider::query()->firstOrFail();

        $this->assertSame('/category/phones', $slider->link);
        $this->assertSame(2, $slider->position);

        Storage::disk('public')->assertExists($slider->image_path);
        Storage::disk('public')->assertExists($slider->mobile_path);
        Storage::disk('public')->assertExists(Slider::thumbPathFor($slider->image_path));

        // Both banners are cropped to the shapes the surface renders, not stored as sent.
        $banner = getimagesize(Storage::disk('public')->path($slider->image_path));
        $mobile = getimagesize(Storage::disk('public')->path($slider->mobile_path));
        $thumb = getimagesize(Storage::disk('public')->path(Slider::thumbPathFor($slider->image_path)));

        $this->assertSame([Slider::BANNER_WIDTH, Slider::BANNER_HEIGHT], [$banner[0], $banner[1]]);
        $this->assertSame([Slider::MOBILE_WIDTH, Slider::MOBILE_HEIGHT], [$mobile[0], $mobile[1]]);
        $this->assertSame([Slider::THUMB_WIDTH, Slider::THUMB_HEIGHT], [$thumb[0], $thumb[1]]);
    }

    public function test_a_slide_without_a_banner_is_refused(): void
    {
        Storage::fake('public');

        $this->from(route('admin.sliders.create'))
            ->post(route('admin.sliders.store'), [
                'link' => '/x',
                'status' => Slider::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_a_slide_without_a_mobile_banner_is_refused(): void
    {
        Storage::fake('public');

        $this->from(route('admin.sliders.create'))
            ->post(route('admin.sliders.store'), [
                'image' => UploadedFile::fake()->image('banner.png', 1920, 640),
                'link' => '/x',
                'status' => Slider::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('image_mobile');
    }

    public function test_a_blank_position_appends_the_slide(): void
    {
        Storage::fake('public');

        Slider::factory()->create(['position' => 7]);

        $this->post(route('admin.sliders.store'), [
            'image' => UploadedFile::fake()->image('banner.png', 1920, 640),
            'image_mobile' => UploadedFile::fake()->image('mobile.png', 1080, 1080),
            'status' => Slider::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.sliders.index'));

        $this->assertSame(8, Slider::query()->max('position'));
    }

    public function test_a_new_banner_replaces_the_old_pair(): void
    {
        Storage::fake('public');

        $slider = Slider::factory()->create([
            'image_path' => 'sliders/old.webp',
            'mobile_path' => 'sliders/old-mobile.webp',
        ]);

        Storage::disk('public')->put('sliders/old.webp', 'old');
        Storage::disk('public')->put('sliders/old-thumb.webp', 'old');
        Storage::disk('public')->put('sliders/old-mobile.webp', 'old');

        $this->put(route('admin.sliders.update', $slider), [
            'image' => UploadedFile::fake()->image('new.png', 2000, 700),
            'image_mobile' => UploadedFile::fake()->image('new-mobile.png', 1000, 1000),
            'link' => '/new',
            'status' => Slider::STATUS_ACTIVE,
            'position' => 1,
        ])->assertRedirect(route('admin.sliders.index'));

        $slider->refresh();

        $this->assertNotSame('sliders/old.webp', $slider->image_path);
        $this->assertNotSame('sliders/old-mobile.webp', $slider->mobile_path);
        Storage::disk('public')->assertMissing('sliders/old.webp');
        Storage::disk('public')->assertMissing('sliders/old-thumb.webp');
        Storage::disk('public')->assertMissing('sliders/old-mobile.webp');
        Storage::disk('public')->assertExists($slider->image_path);
        Storage::disk('public')->assertExists($slider->mobile_path);
        Storage::disk('public')->assertExists(Slider::thumbPathFor($slider->image_path));
    }

    public function test_updating_without_a_banner_keeps_the_one_it_has(): void
    {
        Storage::fake('public');

        $slider = Slider::factory()->create([
            'image_path' => 'sliders/keep.webp',
            'mobile_path' => 'sliders/keep-mobile.webp',
        ]);

        $this->put(route('admin.sliders.update', $slider), [
            'link' => '/kept',
            'status' => Slider::STATUS_INACTIVE,
            'position' => 4,
        ])->assertRedirect(route('admin.sliders.index'));

        $slider->refresh();

        $this->assertSame('sliders/keep.webp', $slider->image_path);
        $this->assertSame('sliders/keep-mobile.webp', $slider->mobile_path);
        $this->assertSame(Slider::STATUS_INACTIVE, $slider->status);
        $this->assertSame(4, $slider->position);
    }

    public function test_deleting_a_slide_removes_its_banners_and_thumbnail(): void
    {
        Storage::fake('public');

        $slider = Slider::factory()->create([
            'image_path' => 'sliders/gone.webp',
            'mobile_path' => 'sliders/gone-mobile.webp',
        ]);

        Storage::disk('public')->put('sliders/gone.webp', 'x');
        Storage::disk('public')->put('sliders/gone-thumb.webp', 'x');
        Storage::disk('public')->put('sliders/gone-mobile.webp', 'x');

        $this->delete(route('admin.sliders.destroy', $slider))
            ->assertRedirect(route('admin.sliders.index'));

        $this->assertDatabaseMissing('sliders', ['id' => $slider->getKey()]);
        Storage::disk('public')->assertMissing('sliders/gone.webp');
        Storage::disk('public')->assertMissing('sliders/gone-thumb.webp');
        Storage::disk('public')->assertMissing('sliders/gone-mobile.webp');
    }

    public function test_the_toggle_flips_a_slide_in_and_out_of_the_run(): void
    {
        $slider = Slider::factory()->create(['status' => Slider::STATUS_ACTIVE]);

        $this->patch(route('admin.sliders.toggle', $slider))->assertRedirect();
        $this->assertSame(Slider::STATUS_INACTIVE, $slider->refresh()->status);

        $this->patch(route('admin.sliders.toggle', $slider))->assertRedirect();
        $this->assertSame(Slider::STATUS_ACTIVE, $slider->refresh()->status);
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->get(route('admin.sliders.index'))->assertForbidden();
    }
}
