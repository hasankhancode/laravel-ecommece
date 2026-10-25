<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Role;
use App\Models\TrackingIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrackingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create();

        $this->admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($this->admin, 'admin');
    }

    public function test_each_platform_names_its_own_identifier(): void
    {
        // One column, three names, in the order the form offers the platforms.
        $this->assertSame([
            TrackingIntegration::PLATFORM_FACEBOOK => 'Pixel ID',
            TrackingIntegration::PLATFORM_TIKTOK => 'Pixel ID',
            TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS => 'Measurement ID',
            TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER => 'Container ID',
        ], collect(TrackingIntegration::platforms())
            ->mapWithKeys(fn (string $platform): array => [
                $platform => (new TrackingIntegration(['platform' => $platform]))->identifierLabel(),
            ])
            ->all());
    }

    public function test_only_the_meta_driven_platforms_track_from_the_server(): void
    {
        $this->assertTrue((new TrackingIntegration(['platform' => TrackingIntegration::PLATFORM_FACEBOOK]))->supportsServerSide());
        $this->assertTrue((new TrackingIntegration(['platform' => TrackingIntegration::PLATFORM_TIKTOK]))->supportsServerSide());
        $this->assertFalse((new TrackingIntegration(['platform' => TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS]))->supportsServerSide());
        $this->assertFalse((new TrackingIntegration(['platform' => TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER]))->supportsServerSide());
    }

    public function test_the_credential_a_row_asks_for_is_named_for_its_platform(): void
    {
        $this->assertSame('Access Token (CAPI)', (new TrackingIntegration(['platform' => TrackingIntegration::PLATFORM_FACEBOOK]))->tokenLabel());
        $this->assertSame('Events API Token', (new TrackingIntegration(['platform' => TrackingIntegration::PLATFORM_TIKTOK]))->tokenLabel());
    }

    public function test_the_stored_token_is_ciphertext_and_reads_back_whole(): void
    {
        $integration = TrackingIntegration::factory()->withToken('EAAG-super-secret-value')->create();

        $this->assertSame('EAAG-super-secret-value', $integration->refresh()->access_token);
        $this->assertNotSame(
            'EAAG-super-secret-value',
            DB::table('tracking_integrations')->where('id', $integration->getKey())->value('access_token'),
            'The token must not be readable in the column itself.',
        );
    }

    public function test_the_list_may_show_the_last_four_characters_of_a_token_and_no_more(): void
    {
        $integration = TrackingIntegration::factory()->withToken('EAAG-super-secret-value')->create();

        $this->assertTrue($integration->hasToken());
        $this->assertSame('•••• alue', $integration->maskedToken());
        $this->assertStringNotContainsString('secret', (string) $integration->maskedToken());
    }

    public function test_an_integration_without_a_token_has_nothing_to_mask(): void
    {
        $integration = TrackingIntegration::factory()->create();

        $this->assertFalse($integration->hasToken());
        $this->assertNull($integration->maskedToken());
    }

    public function test_the_scopes_narrow_to_the_rows_they_name(): void
    {
        TrackingIntegration::factory()->count(2)->create();
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_TIKTOK)->inactive()->create();
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS)->create();

        $this->assertSame(3, TrackingIntegration::query()->active()->count());
        $this->assertSame(2, TrackingIntegration::query()->ofPlatform(TrackingIntegration::PLATFORM_FACEBOOK)->count());
        $this->assertSame(1, TrackingIntegration::query()->ofPlatform(TrackingIntegration::PLATFORM_TIKTOK)->count());
        $this->assertFalse(TrackingIntegration::query()->ofPlatform(TrackingIntegration::PLATFORM_TIKTOK)->firstOrFail()->isActive());
    }

    public function test_an_empty_list_says_so_and_carries_the_action_that_fills_it(): void
    {
        $this->get(route('admin.settings.tracking.index'))
            ->assertOk()
            ->assertSee('No tracking integrations yet.')
            ->assertSee('New integration');
    }

    public function test_the_page_counts_what_is_live_and_what_each_platform_holds(): void
    {
        TrackingIntegration::factory()->count(2)->create();
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_TIKTOK)->inactive()->create();
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS)->create();

        $this->get(route('admin.settings.tracking.index'))
            ->assertOk()
            ->assertViewHas('totalActive', 3)
            ->assertViewHas('facebook', 2)
            ->assertViewHas('analytics', 1)
            ->assertViewHas('tiktok', 1);
    }

    public function test_a_facebook_integration_is_stored_with_its_credential(): void
    {
        $this->post(route('admin.settings.tracking.store'), $this->payload([
            'access_token' => 'EAAG-secret-3f2a',
            'test_event_code' => 'TEST1234',
            'server_side' => '1',
        ]))->assertRedirect(route('admin.settings.tracking.index'));

        $integration = TrackingIntegration::query()->firstOrFail();

        $this->assertSame('Main Facebook pixel', $integration->name);
        $this->assertSame('EAAG-secret-3f2a', $integration->access_token);
        $this->assertSame('TEST1234', $integration->test_event_code);
        $this->assertTrue($integration->server_side);
        $this->assertTrue($integration->active);
    }

    public function test_a_browser_platform_keeps_none_of_the_credential_it_was_sent(): void
    {
        // The form carries these whether or not the platform can hold them; the server is
        // what decides, so a change of platform cannot leave a credential behind.
        $this->post(route('admin.settings.tracking.store'), $this->payload([
            'platform' => TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS,
            'identifier' => 'G-ABCDEFGHIJ',
            'access_token' => 'leaked-token',
            'test_event_code' => 'TEST9999',
            'server_side' => '1',
        ]))->assertRedirect();

        $integration = TrackingIntegration::query()->firstOrFail();

        $this->assertNull($integration->access_token);
        $this->assertNull($integration->test_event_code);
        $this->assertFalse($integration->server_side);
    }

    public function test_a_platform_may_hold_many_rows_but_only_one_of_each_identifier(): void
    {
        $this->post(route('admin.settings.tracking.store'), $this->payload(['identifier' => '111111111111111']))->assertRedirect();
        $this->post(route('admin.settings.tracking.store'), $this->payload(['identifier' => '222222222222222']))->assertRedirect();

        // The same pixel twice is the same pixel twice.
        $this->post(route('admin.settings.tracking.store'), $this->payload(['identifier' => '222222222222222']))
            ->assertSessionHasErrors('identifier');

        // The same number on another platform is another platform's pixel.
        $this->post(route('admin.settings.tracking.store'), $this->payload([
            'platform' => TrackingIntegration::PLATFORM_TIKTOK,
            'identifier' => '222222222222222',
        ]))->assertRedirect();

        $this->assertSame(3, TrackingIntegration::query()->count());
    }

    public function test_a_blank_name_or_identifier_is_refused(): void
    {
        $this->post(route('admin.settings.tracking.store'), $this->payload([
            'name' => '',
            'identifier' => '',
        ]))->assertSessionHasErrors(['name', 'identifier']);

        $this->assertSame(0, TrackingIntegration::query()->count());
    }

    public function test_a_refused_save_does_not_carry_the_credential_back_to_the_form(): void
    {
        $this->post(route('admin.settings.tracking.store'), $this->payload([
            'name' => '',
            'access_token' => 'EAAG-should-not-flash',
        ]))->assertSessionHasErrors('name');

        $this->get(route('admin.settings.tracking.create'))
            ->assertOk()
            ->assertDontSee('EAAG-should-not-flash')
            // The rest of the work does come back, as it does on every other form.
            ->assertSee('Main Facebook pixel');
    }

    public function test_the_edit_form_never_renders_the_stored_token(): void
    {
        $integration = TrackingIntegration::factory()->withToken('EAAG-never-rendered-3f2a')->create();

        $this->get(route('admin.settings.tracking.edit', $integration))
            ->assertOk()
            ->assertDontSee('EAAG-never-rendered-3f2a')
            ->assertSee('A token is stored.')
            ->assertSee('Remove the stored token');
    }

    public function test_saving_with_the_credential_field_blank_keeps_the_stored_token(): void
    {
        $integration = TrackingIntegration::factory()->withToken('EAAG-keep-me-3f2a')->create();

        $this->put(route('admin.settings.tracking.update', $integration), $this->payload([
            'name' => 'Renamed',
            'identifier' => $integration->identifier,
            'test_event_code' => $integration->test_event_code,
        ]))->assertRedirect(route('admin.settings.tracking.index'));

        $integration->refresh();

        $this->assertSame('EAAG-keep-me-3f2a', $integration->access_token);
        $this->assertSame('Renamed', $integration->name);
    }

    public function test_a_typed_credential_replaces_the_stored_one(): void
    {
        $integration = TrackingIntegration::factory()->withToken('EAAG-old-3f2a')->create();

        $this->put(route('admin.settings.tracking.update', $integration), $this->payload([
            'identifier' => $integration->identifier,
            'access_token' => 'EAAG-new-9z8y',
        ]))->assertRedirect();

        $this->assertSame('EAAG-new-9z8y', $integration->refresh()->access_token);
    }

    public function test_removing_the_stored_credential_clears_it(): void
    {
        $integration = TrackingIntegration::factory()->withToken('EAAG-go-away-3f2a')->create();

        $this->put(route('admin.settings.tracking.update', $integration), $this->payload([
            'identifier' => $integration->identifier,
            'access_token' => '',
            'remove_token' => '1',
        ]))->assertRedirect();

        $integration->refresh();

        $this->assertNull($integration->access_token);
        $this->assertFalse($integration->hasToken());
    }

    public function test_moving_a_row_to_a_browser_platform_clears_what_it_cannot_hold(): void
    {
        $integration = TrackingIntegration::factory()
            ->withToken('EAAG-move-me-3f2a')
            ->serverSide()
            ->create();

        $this->put(route('admin.settings.tracking.update', $integration), $this->payload([
            'platform' => TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER,
            'identifier' => 'GTM-ABCDEFG',
            'access_token' => 'EAAG-still-here',
            'test_event_code' => 'TEST1234',
            'server_side' => '1',
        ]))->assertRedirect();

        $integration->refresh();

        $this->assertSame(TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER, $integration->platform);
        $this->assertNull($integration->access_token);
        $this->assertNull($integration->test_event_code);
        $this->assertFalse($integration->server_side);
    }

    public function test_a_row_may_be_saved_without_tripping_over_its_own_identifier(): void
    {
        $integration = TrackingIntegration::factory()->create();

        $this->put(route('admin.settings.tracking.update', $integration), $this->payload([
            'identifier' => $integration->identifier,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, TrackingIntegration::query()->count());
    }

    public function test_the_switch_turns_one_row_on_and_off(): void
    {
        $integration = TrackingIntegration::factory()->create();
        $other = TrackingIntegration::factory()->create();

        $this->patch(route('admin.settings.tracking.toggle', $integration))->assertRedirect();

        $this->assertFalse($integration->refresh()->isActive());
        $this->assertTrue($other->refresh()->isActive(), 'Only the row that was switched moved.');

        $this->patch(route('admin.settings.tracking.toggle', $integration))->assertRedirect();

        $this->assertTrue($integration->refresh()->isActive());
    }

    public function test_an_integration_can_be_deleted(): void
    {
        $integration = TrackingIntegration::factory()->create(['name' => 'Wrong pixel']);

        $this->delete(route('admin.settings.tracking.destroy', $integration))
            ->assertRedirect(route('admin.settings.tracking.index'));

        $this->assertSame(0, TrackingIntegration::query()->count());
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $integration = TrackingIntegration::factory()->create(['name' => 'Main Facebook pixel']);
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->get(route('admin.settings.tracking.index'))->assertForbidden();
        $this->get(route('admin.settings.tracking.create'))->assertForbidden();
        $this->post(route('admin.settings.tracking.store'), $this->payload())->assertForbidden();
        $this->get(route('admin.settings.tracking.edit', $integration))->assertForbidden();
        $this->put(route('admin.settings.tracking.update', $integration), $this->payload())->assertForbidden();
        $this->patch(route('admin.settings.tracking.toggle', $integration))->assertForbidden();
        $this->delete(route('admin.settings.tracking.destroy', $integration))->assertForbidden();

        $this->assertSame(1, TrackingIntegration::query()->count());
        $this->assertSame('Main Facebook pixel', $integration->refresh()->name);
    }

    /**
     * The payload the form sends, with the fields this test cares about spelled out.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'platform' => TrackingIntegration::PLATFORM_FACEBOOK,
            'name' => 'Main Facebook pixel',
            'identifier' => '123456789012345',
            'access_token' => '',
            'test_event_code' => '',
            'active' => '1',
            ...$overrides,
        ];
    }
}
