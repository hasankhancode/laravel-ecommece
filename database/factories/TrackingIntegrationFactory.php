<?php

namespace Database\Factories;

use App\Models\TrackingIntegration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrackingIntegration>
 */
class TrackingIntegrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'platform' => TrackingIntegration::PLATFORM_FACEBOOK,
            'name' => fake()->unique()->words(2, true),
            'identifier' => fake()->unique()->numerify('###############'),
            'access_token' => null,
            'test_event_code' => null,
            'server_side' => false,
            'active' => true,
        ];
    }

    /**
     * Put the integration on one platform.
     */
    public function forPlatform(string $platform): static
    {
        return $this->state(fn (): array => ['platform' => $platform]);
    }

    /**
     * Hold the integration back from the shop.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }

    /**
     * Track from the server as well as the browser.
     */
    public function serverSide(): static
    {
        return $this->state(fn (): array => ['server_side' => true]);
    }

    /**
     * Store a credential, built to the shape a real one has.
     */
    public function withToken(?string $token = null): static
    {
        return $this->state(fn (): array => [
            'access_token' => $token ?? 'EAAG'.fake()->unique()->regexify('[A-Za-z0-9]{40}'),
            'test_event_code' => 'TEST'.fake()->unique()->numberBetween(1000, 9999),
        ]);
    }
}
