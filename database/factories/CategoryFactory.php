<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'parent_id' => null,
            'name' => Str::headline($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'icon_path' => null,
            'status' => Category::STATUS_ACTIVE,
        ];
    }

    /**
     * Put the category under the given parent.
     */
    public function under(Category $parent): static
    {
        return $this->state(fn (): array => ['parent_id' => $parent->getKey()]);
    }

    /**
     * Mark the category inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => Category::STATUS_INACTIVE]);
    }
}
