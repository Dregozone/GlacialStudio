<?php

namespace Database\Factories;

use App\Enums\ProductAudience;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'audience' => ProductAudience::Consumer,
            'description' => fake()->sentence(),
            'features' => 'Fast|Reliable|Simple',
            'default' => false,
            'monthly_price' => 4.99,
            'yearly_price' => 49.99,
            'one_time_price' => null,
            'active' => true,
            'order' => 0,
            'img' => null,
            'link' => fake()->url(),
            'demo_request' => false,
        ];
    }

    /**
     * A product sold to businesses, with a demo request as its main call to action.
     */
    public function forBusiness(): static
    {
        return $this->state(fn (): array => [
            'audience' => ProductAudience::Business,
            'demo_request' => true,
            'monthly_price' => null,
            'yearly_price' => 8999,
        ]);
    }

    /**
     * A product hidden from the site.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }

    /**
     * A product with every optional detail page section filled in.
     */
    public function withDetails(): static
    {
        return $this->state(fn (): array => [
            'tagline' => fake()->sentence(),
            'long_description' => fake()->paragraph(),
            'highlights' => [
                ['title' => 'Quick to set up', 'description' => fake()->sentence()],
                ['title' => 'Works anywhere', 'description' => fake()->sentence()],
            ],
            'faq' => [
                ['question' => 'Is there a free trial?', 'answer' => fake()->sentence()],
            ],
            'screenshots' => [
                ['img' => 'planner.png', 'alt' => 'Dashboard'],
            ],
            'cta_label' => 'Try it now',
        ]);
    }
}
