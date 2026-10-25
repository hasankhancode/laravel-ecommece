<?php

namespace Database\Factories;

use App\Models\Slider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Slider>
 */
class SliderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'image_path' => Slider::IMAGE_DIRECTORY.'/'.Str::random(40).'.webp',
            'mobile_path' => Slider::IMAGE_DIRECTORY.'/'.Str::random(40).'-mobile.webp',
            'link' => fake()->optional()->url(),
            'status' => Slider::STATUS_ACTIVE,
            'position' => fake()->numberBetween(0, 20),
        ];
    }

    /**
     * Hold the slide back from the run.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => Slider::STATUS_INACTIVE]);
    }

    /**
     * Put the slide at a chosen place in the run.
     */
    public function atPosition(int $position): static
    {
        return $this->state(fn (): array => ['position' => $position]);
    }
}
