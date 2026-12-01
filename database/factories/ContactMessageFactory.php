<?php

namespace Database\Factories;

use App\Enums\BudgetBand;
use App\Enums\ProjectTimeline;
use App\Enums\ProjectType;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'message' => fake()->paragraph(),
            'status' => ContactMessage::STATUS_NEW,
        ];
    }

    /**
     * A message with every qualifying field answered.
     */
    public function qualified(): static
    {
        return $this->state(fn (): array => [
            'project_type' => fake()->randomElement(ProjectType::cases()),
            'budget' => fake()->randomElement(BudgetBand::cases()),
            'timeline' => fake()->randomElement(ProjectTimeline::cases()),
            'referral_source' => fake()->randomElement(['Google', 'A friend', 'Facebook']),
        ]);
    }
}
