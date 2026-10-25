<?php

namespace Tests\Feature;

use App\Couriers\Pathao\PathaoClient;
use App\Couriers\Pathao\PathaoException;
use App\Couriers\Pathao\PathaoTokenManager;
use App\Models\Admin;
use App\Models\Courier;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PathaoClientTest extends TestCase
{
    use RefreshDatabase;

    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->courier = Courier::factory()->pathao()->create();
    }

    public function test_a_first_token_is_asked_for_with_the_password_grant_and_saved_with_its_expiry(): void
    {
        Http::fake([
            '*/issue-token' => Http::response([
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'access_token' => 'first-token',
                'refresh_token' => 'first-refresh',
            ]),
        ]);

        $token = app(PathaoTokenManager::class)->token($this->courier);

        $this->assertSame('first-token', $token);

        $this->courier->refresh();

        $this->assertSame('first-token', $this->courier->access_token);
        $this->assertSame('first-refresh', $this->courier->refresh_token);
        $this->assertNotNull($this->courier->token_expires_at);

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/issue-token')
                && $request['grant_type'] === 'password'
                && $request['client_id'] === 'test-client'
                && $request['username'] === 'merchant@example.com';
        });
    }

    public function test_a_usable_token_is_spent_without_asking_again(): void
    {
        $this->courier->forceFill([
            'access_token' => 'still-good',
            'token_expires_at' => now()->addHour(),
        ])->save();

        Http::fake();

        $this->assertSame('still-good', app(PathaoTokenManager::class)->token($this->courier->fresh()));

        Http::assertNothingSent();
    }

    public function test_a_lapsed_token_is_refreshed_and_the_returned_pair_replaces_the_old_one(): void
    {
        $this->courier->forceFill([
            'access_token' => 'stale',
            'refresh_token' => 'the-refresh',
            'token_expires_at' => now()->subMinute(),
        ])->save();

        Http::fake([
            '*/issue-token' => Http::response([
                'expires_in' => 3600,
                'access_token' => 'new-token',
                'refresh_token' => 'new-refresh',
            ]),
        ]);

        $this->assertSame('new-token', app(PathaoTokenManager::class)->token($this->courier->fresh()));
        $this->assertSame('new-refresh', $this->courier->fresh()->refresh_token);

        Http::assertSent(fn (Request $request): bool => $request['grant_type'] === 'refresh_token'
            && $request['refresh_token'] === 'the-refresh');
    }

    public function test_a_refused_refresh_falls_back_to_the_password_grant_once(): void
    {
        $this->courier->forceFill([
            'access_token' => 'stale',
            'refresh_token' => 'dead-refresh',
            'token_expires_at' => now()->subMinute(),
        ])->save();

        Http::fake([
            '*/issue-token' => Http::sequence()
                ->push(['message' => 'Unauthorized'], 401)
                ->push(['expires_in' => 600, 'access_token' => 'granted', 'refresh_token' => 'fresh']),
        ]);

        $this->assertSame('granted', app(PathaoTokenManager::class)->token($this->courier->fresh()));

        Http::assertSentCount(2);
    }

    public function test_a_create_order_reads_the_consignment_back(): void
    {
        $this->courier->forceFill(['access_token' => 'tok', 'token_expires_at' => now()->addHour()])->save();

        Http::fake([
            '*/aladdin/api/v1/orders' => Http::response([
                'message' => 'Order Created Successfully',
                'type' => 'success',
                'code' => 200,
                'data' => [
                    'consignment_id' => 884422,
                    'merchant_order_id' => '17',
                    'order_status' => 'Pending',
                    'delivery_fee' => 80,
                ],
            ]),
        ]);

        $result = app(PathaoClient::class)->createOrder($this->courier, ['store_id' => 1]);

        $this->assertSame('884422', $result['consignment_id']);
        $this->assertSame('Pending', $result['order_status']);
        $this->assertSame(80.0, $result['delivery_fee']);
    }

    public function test_a_refusal_is_not_ambiguous(): void
    {
        $this->courier->forceFill(['access_token' => 'tok', 'token_expires_at' => now()->addHour()])->save();

        Http::fake([
            '*/aladdin/api/v1/orders' => Http::response(['message' => 'recipient_phone must be 11 characters'], 422),
        ]);

        try {
            app(PathaoClient::class)->createOrder($this->courier, []);
            $this->fail('A refused booking must throw.');
        } catch (PathaoException $exception) {
            $this->assertFalse($exception->ambiguous);
            $this->assertSame(422, $exception->status);
            $this->assertStringContainsString('11 characters', $exception->getMessage());
        }
    }

    public function test_a_server_fault_is_ambiguous(): void
    {
        $this->courier->forceFill(['access_token' => 'tok', 'token_expires_at' => now()->addHour()])->save();

        Http::fake([
            '*/aladdin/api/v1/orders' => Http::response(['message' => 'boom'], 500),
        ]);

        try {
            app(PathaoClient::class)->createOrder($this->courier, []);
            $this->fail('A server fault must throw.');
        } catch (PathaoException $exception) {
            $this->assertTrue($exception->ambiguous, 'A 500 may have booked a parcel.');
        }
    }

    public function test_a_success_without_a_consignment_is_ambiguous(): void
    {
        $this->courier->forceFill(['access_token' => 'tok', 'token_expires_at' => now()->addHour()])->save();

        Http::fake([
            '*/aladdin/api/v1/orders' => Http::response(['message' => 'ok', 'data' => []]),
        ]);

        $this->expectException(PathaoException::class);

        try {
            app(PathaoClient::class)->createOrder($this->courier, []);
        } catch (PathaoException $exception) {
            $this->assertTrue($exception->ambiguous);

            throw $exception;
        }
    }

    public function test_a_lapsed_token_during_a_call_is_renewed_once_and_the_call_replayed(): void
    {
        $this->courier->forceFill(['access_token' => 'tok', 'token_expires_at' => now()->addHour()])->save();

        Http::fake([
            '*/aladdin/api/v1/city-list' => Http::sequence()
                ->push(['message' => 'Unauthenticated'], 401)
                ->push(['data' => ['data' => [['city_id' => 1, 'city_name' => 'Dhaka']]]]),
            '*/issue-token' => Http::response(['expires_in' => 600, 'access_token' => 'renewed', 'refresh_token' => 'r']),
        ]);

        $cities = app(PathaoClient::class)->cities($this->courier);

        $this->assertSame([['id' => 1, 'name' => 'Dhaka']], $cities);
    }

    public function test_the_location_lists_are_read_from_data_data_and_mapped(): void
    {
        $this->courier->forceFill(['access_token' => 'tok', 'token_expires_at' => now()->addHour()])->save();

        Http::fake([
            '*/cities/4/zone-list' => Http::response([
                'data' => ['data' => [
                    ['zone_id' => 298, 'zone_name' => ' 60 feet '],
                    ['zone_id' => 1070, 'zone_name' => 'Abdullahpur Uttara'],
                ]],
            ]),
        ]);

        $zones = app(PathaoClient::class)->zones($this->courier, 4);

        $this->assertSame([
            ['id' => 298, 'name' => '60 feet'],
            ['id' => 1070, 'name' => 'Abdullahpur Uttara'],
        ], $zones);
    }

    public function test_the_form_gets_the_cities_from_the_console_and_they_are_cached(): void
    {
        $this->courier->update(['active' => true]);

        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => config('admin.super_admin_role')]));

        Http::fake([
            '*/issue-token' => Http::response(['expires_in' => 600, 'access_token' => 'a-token', 'refresh_token' => 'r']),
            '*/city-list' => Http::response(['data' => ['data' => [['city_id' => 1, 'city_name' => 'Dhaka']]]]),
        ]);

        $this->actingAs($admin, 'admin')
            ->getJson(route('admin.couriers.pathao.cities'))
            ->assertOk()
            ->assertExactJson(['data' => [['id' => 1, 'name' => 'Dhaka']]]);

        $this->actingAs($admin, 'admin')
            ->getJson(route('admin.couriers.pathao.cities'))
            ->assertOk();

        Http::assertSentCount(2); // one token, one list
    }

    public function test_the_console_says_so_when_the_courier_has_no_credentials(): void
    {
        $this->courier->update(['client_secret' => null]);

        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => config('admin.super_admin_role')]));

        Http::fake();

        $this->actingAs($admin, 'admin')
            ->getJson(route('admin.couriers.pathao.cities'))
            ->assertStatus(422)
            ->assertJson(['message' => 'The courier has no API credentials yet.']);
    }
}
