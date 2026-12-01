<?php

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the five step process on the homepage', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('How I <span class="gradient-text">Work</span>', false)
        ->assertSeeInOrder([
            'Discovery call',
            'Fixed quote and timeframe',
            'Build with regular previews',
            'Launch',
            'Ongoing support',
        ]);
});

it('lists what is included in each service package at the current prices', function () {
    $webApplication = Service::query()->where('name', 'Web Application Development')->sole();

    expect($webApplication->features)->toContain('Launch and deployment')
        ->and($webApplication->one_time_price)->toEqual(999.0)
        ->and($webApplication->description)->not->toContain('team');

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee("What's included", false)
        ->assertSee('Discovery call and written plan')
        ->assertSee('Clear written recommendations')
        ->assertDontSee('team of experts');
});

it('renders the FAQ as keyboard-operable disclosure widgets', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect(substr_count($html, '<details class="glass-card group overflow-hidden" name="faq">'))->toBe(8)
        ->and(substr_count($html, '<summary'))->toBeGreaterThanOrEqual(8)
        ->and($html)->toContain('Who owns the code?')
        ->toContain('Do you work with clients outside the UK?');
});

it('describes the FAQ with FAQPage JSON-LD', function () {
    $html = $this->get(route('home'))->getContent();

    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);

    $faqPage = collect($matches[1])
        ->map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR))
        ->firstWhere('@type', 'FAQPage');

    expect($faqPage)->not->toBeNull()
        ->and($faqPage['mainEntity'])->toHaveCount(8)
        ->and($faqPage['mainEntity'][0])->toMatchArray([
            '@type' => 'Question',
            'name' => 'How much does a project cost?',
        ])
        ->and($faqPage['mainEntity'][0]['acceptedAnswer']['@type'])->toBe('Answer');
});
