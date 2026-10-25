<?php

namespace Database\Factories;

use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'driver' => Courier::DRIVER_MANUAL,
            'logo_path' => null,
            'active' => true,
            'is_static' => false,
        ];
    }

    /**
     * The static courier the application books through.
     */
    public function pathao(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Pathao',
            'slug' => 'pathao',
            'driver' => Courier::DRIVER_PATHAO,
            'is_static' => true,
            'api_base_url' => 'https://courier-api-sandbox.example.test',
            'client_id' => 'test-client',
            'client_secret' => 'test-client-secret',
            'username' => 'merchant@example.com',
            'password' => 'merchant-password',
            'store_id' => '12345',
            'default_weight' => 0.5,
        ]);
    }
}
