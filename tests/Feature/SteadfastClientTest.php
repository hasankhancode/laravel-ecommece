<?php

namespace Tests\Feature;

use App\Couriers\CourierException;
use App\Couriers\Steadfast\SteadfastClient;
use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SteadfastClientTest extends TestCase
{
    use RefreshDatabase;

    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->courier = Courier::factory()->create([
            'name' => 'Steadfast',
            'driver' => Courier::DRIVER_STEADFAST,
            'is_static' => true,
            'api_base_url' => 'https://portal.packzy.example/api/v1',
            'client_id' => 'the-api-key',
            'client_secret' => 'the-secret-key',
        ]);
    }

    public function test_a_booking_reads_the_tracking_code_and_the_consignment(): void
    {
        Http::fake(['*/create_order' => Http::response($this->consignment())]);

        $result = app(SteadfastClient::class)->createOrder($this->courier, ['invoice' => '17']);

        $this->assertSame('1424107', $result['external_id']);
        $this->assertSame('15BAEB8A', $result['tracking_id']);
        $this->assertSame('in_review', $result['status']);
        $this->assertNull($result['fee'], 'Steadfast quotes no delivery fee at booking.');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Api-Key', 'the-api-key')
            && $request->hasHeader('Secret-Key', 'the-secret-key')
            && str_ends_with($request->url(), '/create_order'));
    }

    public function test_bad_keys_stop_at_the_first_answer_without_a_retry(): void
    {
        Http::fake(['*/create_order' => Http::response(['message' => 'Unauthenticated'], 401)]);

        try {
            app(SteadfastClient::class)->createOrder($this->courier, ['invoice' => '17']);
            $this->fail('A 401 must throw.');
        } catch (CourierException $exception) {
            $this->assertTrue($exception->authFailure());
            $this->assertFalse($exception->ambiguous);
        }

        Http::assertSentCount(1);
    }

    public function test_a_refused_field_is_not_ambiguous_and_says_why(): void
    {
        Http::fake(['*/create_order' => Http::response([
            'status' => 422,
            'message' => 'The recipient phone field is required.',
        ], 422)]);

        try {
            app(SteadfastClient::class)->createOrder($this->courier, ['invoice' => '17']);
            $this->fail('A 422 must throw.');
        } catch (CourierException $exception) {
            $this->assertFalse($exception->ambiguous);
            $this->assertSame(422, $exception->status);
            $this->assertStringContainsString('recipient phone', $exception->getMessage());
        }
    }

    public function test_a_200_whose_body_reports_a_failure_is_not_a_booking(): void
    {
        Http::fake(['*/create_order' => Http::response([
            'status' => 500,
            'message' => 'Something went wrong upstream.',
        ])]);

        try {
            app(SteadfastClient::class)->createOrder($this->courier, ['invoice' => '17']);
            $this->fail('A failing body must throw.');
        } catch (CourierException $exception) {
            $this->assertTrue($exception->ambiguous);
            $this->assertStringContainsString('Something went wrong upstream.', $exception->getMessage());
        }
    }

    public function test_a_success_without_a_consignment_is_ambiguous(): void
    {
        Http::fake(['*/create_order' => Http::response(['status' => 200, 'message' => 'ok'])]);

        try {
            app(SteadfastClient::class)->createOrder($this->courier, ['invoice' => '17']);
            $this->fail('A missing consignment must throw.');
        } catch (CourierException $exception) {
            $this->assertTrue($exception->ambiguous);
        }
    }

    public function test_a_timeout_is_unknown_rather_than_failed(): void
    {
        Http::fake([
            '*/create_order' => fn () => throw new ConnectionException('Operation timed out'),
        ]);

        try {
            app(SteadfastClient::class)->createOrder($this->courier, ['invoice' => '17']);
            $this->fail('A timeout must throw.');
        } catch (CourierException $exception) {
            $this->assertTrue($exception->ambiguous);
        }
    }

    public function test_a_server_fault_is_ambiguous(): void
    {
        Http::fake(['*/create_order' => Http::response(['message' => 'boom'], 500)]);

        try {
            app(SteadfastClient::class)->createOrder($this->courier, ['invoice' => '17']);
            $this->fail('A 500 must throw.');
        } catch (CourierException $exception) {
            $this->assertTrue($exception->ambiguous);
        }
    }

    /**
     * The body Steadfast answers a good booking with.
     *
     * @return array<string, mixed>
     */
    private function consignment(): array
    {
        return [
            'status' => 200,
            'message' => 'Consignment has been created successfully.',
            'consignment' => [
                'consignment_id' => 1424107,
                'invoice' => '17',
                'tracking_code' => '15BAEB8A',
                'recipient_name' => 'Rakib Hasan',
                'recipient_phone' => '01712345678',
                'recipient_address' => 'House 4, Road 2, Dhanmondi',
                'cod_amount' => 1060,
                'status' => 'in_review',
            ],
        ];
    }
}
