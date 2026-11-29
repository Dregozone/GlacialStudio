<?php

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

it('shows the fixed last updated date on the legal pages, not today', function (string $routeName, string $configKey) {
    Carbon::setTestNow('2030-06-15 12:00:00');
    config(["legal.{$configKey}" => '2026-11-28']);

    $this->get(route($routeName))
        ->assertSuccessful()
        ->assertSee('Last updated: 28 November 2026')
        ->assertDontSee('15 June 2030');
})->with([
    'privacy policy' => ['privacy-policy', 'privacy_updated'],
    'terms of service' => ['terms-of-service', 'terms_updated'],
]);

it('describes only what the site collects, with the retention period', function () {
    config(['legal.contact_message_retention_months' => 24]);

    $this->get(route('privacy-policy'))
        ->assertSuccessful()
        ->assertSee('Cloudflare Turnstile')
        ->assertSee('https://www.cloudflare.com/privacypolicy/', false)
        ->assertSee('https://ico.org.uk/make-a-complaint/', false)
        ->assertSee('24 months after they were last')
        ->assertSee('strictly necessary')
        ->assertDontSee('newsletter sign')
        ->assertDontSee('Subscribe to our newsletter')
        ->assertDontSee('Apply for employment')
        ->assertDontSee('job title')
        ->assertDontSee('analyze website traffic');
});

it('does not show a cookie consent banner', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee('gs-cookie-consent')
        ->assertDontSee('optional analytics cookies')
        ->assertDontSee('Accept All');
});

it('prunes contact messages past the retention period and keeps recent ones', function () {
    config(['legal.contact_message_retention_months' => 24]);
    Carbon::setTestNow('2026-11-28 09:00:00');

    $old = ContactMessage::factory()->create();
    $old->forceFill(['updated_at' => now()->subMonths(24)->subDay()])->saveQuietly();

    $recentlyUpdated = ContactMessage::factory()->create();
    $recentlyUpdated->forceFill([
        'created_at' => now()->subMonths(30),
        'updated_at' => now()->subMonths(23),
    ])->saveQuietly();

    $new = ContactMessage::factory()->create();

    $this->artisan('contact-messages:prune')->assertSuccessful();

    expect(ContactMessage::query()->pluck('id')->sort()->values()->all())
        ->toBe([$recentlyUpdated->id, $new->id]);
});

it('schedules contact message pruning daily', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('contact-messages:prune')
        ->assertSuccessful();
});
