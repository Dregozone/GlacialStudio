<?php

namespace Database\Factories;

use App\Models\PastWork;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PastWork>
 */
class PastWorkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => Str::title(fake()->unique()->words(2, true)),
            'description' => fake()->sentence(),
            'type' => 'website',
            'img' => 'work.png',
            'active' => true,
            'order' => 0,
        ];
    }

    /**
     * Past work hidden from the site.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }
}
