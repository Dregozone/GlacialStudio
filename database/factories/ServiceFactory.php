<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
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
            'features' => 'Planning|Build|Launch',
            'default' => false,
            'monthly_price' => null,
            'yearly_price' => null,
            'one_time_price' => 999,
            'active' => true,
            'order' => 0,
            'img' => 'service.png',
            'link' => null,
        ];
    }

    /**
     * A service hidden from the site.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }
}
