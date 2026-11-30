<?php

namespace Database\Factories;

use App\Enums\PageEventName;
use App\Models\PageEvent;
use App\Models\PageVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageEvent>
 */
class PageEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => PageVisit::today(),
            'visitor_hash' => hash('sha256', fake()->uuid()),
            'name' => PageEventName::CtaClick,
            'target' => 'hero-start',
            'path' => '/',
        ];
    }

    /**
     * Events recorded on a given day.
     */
    public function on(string $date): static
    {
        return $this->state(fn (): array => ['date' => $date]);
    }

    /**
     * An event with a given name and target.
     */
    public function named(PageEventName $name, ?string $target = null): static
    {
        return $this->state(fn (): array => ['name' => $name, 'target' => $target]);
    }
}
