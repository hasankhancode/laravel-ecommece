<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Courier;
use App\Models\OrderShipment;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourierSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Courier $pathao;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = Admin::factory()->create();

        $this->admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($this->admin, 'admin');

        $this->pathao = Courier::factory()->pathao()->create([
            'active' => false,
            'client_secret' => null,
            'password' => null,
        ]);
    }

    public function test_the_list_shows_the_built_in_couriers_and_the_shops_own(): void
    {
        Courier::factory()->create(['name' => 'Steadfast']);

        $this->get(route('admin.settings.couriers.index'))
            ->assertOk()
            ->assertSee('Pathao')
            ->assertSee('Steadfast')
            ->assertSee('Not configured');
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('admin.settings.couriers.index'))->assertForbidden();
    }

    public function test_the_shop_can_add_a_courier_with_a_logo(): void
    {
        $this->post(route('admin.settings.couriers.store'), [
            'name' => 'Steadfast',
            'logo' => UploadedFile::fake()->image('steadfast.png', 900, 300),
            'active' => '1',
        ])->assertRedirect(route('admin.settings.couriers.index'));

        $courier = Courier::query()->where('name', 'Steadfast')->sole();

        $this->assertTrue($courier->isManual());
        $this->assertTrue($courier->active);
        $this->assertNotNull($courier->logo_path);
        Storage::disk('public')->assertExists($courier->logo_path);
    }

    public function test_a_courier_name_is_unique(): void
    {
        Courier::factory()->create(['name' => 'Steadfast']);

        $this->post(route('admin.settings.couriers.store'), ['name' => 'Steadfast'])
            ->assertSessionHasErrors('name');
    }

    public function test_the_shop_can_rename_and_switch_off_its_own_courier(): void
    {
        $courier = Courier::factory()->create(['name' => 'Steadfast']);

        $this->put(route('admin.settings.couriers.update', $courier), [
            'name' => 'Steadfast Express',
        ])->assertRedirect(route('admin.settings.couriers.index'));

        $this->assertSame('Steadfast Express', $courier->refresh()->name);
        $this->assertFalse($courier->active, 'An unchecked switch is off.');
    }

    public function test_the_shop_can_delete_its_own_courier(): void
    {
        $courier = Courier::factory()->create();

        $this->delete(route('admin.settings.couriers.destroy', $courier))
            ->assertRedirect(route('admin.settings.couriers.index'));

        $this->assertNull($courier->fresh());
    }

    public function test_a_courier_with_parcels_booked_through_it_stays(): void
    {
        $courier = Courier::factory()->create();

        OrderShipment::factory()->create(['courier_id' => $courier->getKey()]);

        $this->delete(route('admin.settings.couriers.destroy', $courier))
            ->assertSessionHas('error');

        $this->assertNotNull($courier->fresh());
    }

    public function test_the_built_in_courier_cannot_be_renamed_or_deleted(): void
    {
        $this->get(route('admin.settings.couriers.edit', $this->pathao))->assertForbidden();

        $this->put(route('admin.settings.couriers.update', $this->pathao), ['name' => 'Renamed'])
            ->assertForbidden();

        $this->delete(route('admin.settings.couriers.destroy', $this->pathao))->assertForbidden();

        $this->assertSame('Pathao', $this->pathao->refresh()->name);
    }

    public function test_the_configuration_is_saved_and_the_secret_never_comes_back(): void
    {
        $this->put(route('admin.settings.couriers.configure.update', $this->pathao), [
            'api_base_url' => 'https://api-hermes.pathao.com/',
            'client_id' => 'client-9',
            'client_secret' => 'a-real-secret',
            'username' => 'shop@example.com',
            'password' => 'merchant-password',
            'store_id' => '8841',
            'default_weight' => '0.75',
            'active' => '1',
        ])->assertRedirect(route('admin.settings.couriers.index'));

        $this->pathao->refresh();

        $this->assertSame('https://api-hermes.pathao.com', $this->pathao->api_base_url);
        $this->assertSame('8841', $this->pathao->store_id);
        $this->assertTrue($this->pathao->isConfigured());
        $this->assertTrue($this->pathao->active);

        $this->get(route('admin.settings.couriers.configure', $this->pathao))
            ->assertOk()
            ->assertDontSee('a-real-secret')
            ->assertDontSee('merchant-password')
            ->assertSee('A client secret is stored.');
    }

    public function test_a_blank_secret_keeps_the_stored_one_and_the_switch_clears_it(): void
    {
        $this->put(route('admin.settings.couriers.configure.update', $this->pathao), [
            'client_secret' => 'kept-secret',
            'password' => 'kept-password',
            'api_base_url' => 'https://api-hermes.pathao.com',
            'client_id' => 'client-9',
            'username' => 'shop@example.com',
            'store_id' => '8841',
            'default_weight' => '0.5',
        ])->assertSessionHasNoErrors();

        $this->put(route('admin.settings.couriers.configure.update', $this->pathao), [
            'client_secret' => '',
            'password' => '',
            'api_base_url' => 'https://api-hermes.pathao.com',
            'client_id' => 'client-9',
            'username' => 'shop@example.com',
            'store_id' => '8841',
            'default_weight' => '0.5',
        ])->assertSessionHasNoErrors();

        $this->assertSame('kept-secret', $this->pathao->refresh()->client_secret);

        $this->put(route('admin.settings.couriers.configure.update', $this->pathao), [
            'remove_client_secret' => '1',
            'remove_password' => '1',
            'api_base_url' => 'https://api-hermes.pathao.com',
            'client_id' => 'client-9',
            'username' => 'shop@example.com',
            'store_id' => '8841',
            'default_weight' => '0.5',
        ])->assertSessionHasNoErrors();

        $this->assertNull($this->pathao->refresh()->client_secret);
        $this->assertFalse($this->pathao->isConfigured());
    }

    public function test_the_second_built_in_courier_is_configured_with_two_keys(): void
    {
        $steadfast = Courier::factory()->create([
            'name' => 'Steadfast',
            'slug' => 'steadfast',
            'driver' => Courier::DRIVER_STEADFAST,
            'is_static' => true,
            'active' => false,
        ]);

        $this->get(route('admin.settings.couriers.configure', $steadfast))
            ->assertOk()
            ->assertSee('API key')
            ->assertSee('Secret key')
            ->assertDontSee('Store ID');

        $this->put(route('admin.settings.couriers.configure.update', $steadfast), [
            'api_base_url' => 'https://portal.packzy.com/api/v1',
            'client_id' => 'the-api-key',
            'client_secret' => 'the-secret-key',
            'active' => '1',
        ])->assertSessionHasNoErrors();

        $steadfast->refresh();

        $this->assertTrue($steadfast->isConfigured());
        $this->assertTrue($steadfast->active);
        $this->assertNull($steadfast->username, 'Steadfast has no merchant login to store.');
        $this->assertNull($steadfast->store_id, 'Steadfast has no store id to store.');
    }

    public function test_an_unconfigured_built_in_courier_cannot_be_switched_on(): void
    {
        $this->patch(route('admin.settings.couriers.toggle', $this->pathao))
            ->assertSessionHas('error');

        $this->assertFalse($this->pathao->refresh()->active);
    }

    public function test_the_store_id_must_be_a_positive_integer(): void
    {
        $this->put(route('admin.settings.couriers.configure.update', $this->pathao), [
            'api_base_url' => 'https://api-hermes.pathao.com',
            'client_id' => 'client-9',
            'client_secret' => 'a-secret',
            'username' => 'shop@example.com',
            'password' => 'a-password',
            'store_id' => 'zero',
            'default_weight' => '0.5',
        ])->assertSessionHasErrors('store_id');
    }

    public function test_the_default_weight_stays_inside_what_the_courier_accepts(): void
    {
        $this->put(route('admin.settings.couriers.configure.update', $this->pathao), [
            'api_base_url' => 'https://api-hermes.pathao.com',
            'client_id' => 'client-9',
            'client_secret' => 'a-secret',
            'username' => 'shop@example.com',
            'password' => 'a-password',
            'store_id' => '8841',
            'default_weight' => '11',
        ])->assertSessionHasErrors('default_weight');
    }
}
