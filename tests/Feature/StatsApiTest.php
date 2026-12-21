<?php

use App\Enums\PageEventName;
use App\Models\ContactMessage;
use App\Models\DailyVisitTotal;
use App\Models\PageEvent;
use App\Models\PageVisit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.stats.token' => 'stats-secret']);
    Carbon::setTestNow(Carbon::parse('2026-10-13 09:00:00', 'Europe/London'));
});

it('returns the daily counts for a date', function () {
    PageVisit::factory()->on('2026-10-12')->by('visitor-a')->count(3)->create();
    PageVisit::factory()->on('2026-10-12')->by('visitor-b')->create();
    PageVisit::factory()->on('2026-10-11')->create();

    ContactMessage::factory()->create(['created_at' => Carbon::parse('2026-10-12 00:30:00', 'Europe/London')]);
    ContactMessage::factory()->create(['created_at' => Carbon::parse('2026-10-12 23:30:00', 'Europe/London')]);
    ContactMessage::factory()->create(['created_at' => Carbon::parse('2026-10-11 23:30:00', 'Europe/London')]);
    ContactMessage::factory()->create(['created_at' => Carbon::parse('2026-10-13 00:30:00', 'Europe/London')]);

    $this->withToken('stats-secret')
        ->getJson('/api/stats/daily?date=2026-10-12')
        ->assertOk()
        ->assertExactJson([
            'app' => 'Glacial Studio',
            'date' => '2026-10-12',
            'contact_messages' => 2,
            'visits' => ['human' => 4, 'unique' => 2],
            'events' => ['totals' => [], 'targets' => []],
            'referrers' => [],
            'follow_ups_due' => 0,
        ]);
});

it('adds event counts and the top referrers without changing the other keys', function () {
    PageEvent::factory()->on('2026-10-12')->named(PageEventName::CtaClick, 'hero-start')->count(3)->create();
    PageEvent::factory()->on('2026-10-12')->named(PageEventName::CtaClick, 'portfolio-start')->create();
    PageEvent::factory()->on('2026-10-12')->named(PageEventName::FormStart, 'contact')->count(2)->create();
    PageEvent::factory()->on('2026-10-11')->named(PageEventName::FormSubmit, 'contact')->create();

    PageVisit::factory()->on('2026-10-12')->count(3)->create(['referrer_host' => 'www.google.com']);
    PageVisit::factory()->on('2026-10-12')->create(['referrer_host' => 'duckduckgo.com']);
    PageVisit::factory()->on('2026-10-12')->create();
    foreach (range(1, 11) as $number) {
        PageVisit::factory()->on('2026-10-12')->create(['referrer_host' => "site{$number}.example"]);
    }

    $response = $this->withToken('stats-secret')
        ->getJson('/api/stats/daily?date=2026-10-12')
        ->assertOk()
        ->assertJsonPath('visits', ['human' => 16, 'unique' => 16])
        ->assertJsonPath('events.totals', ['cta_click' => 4, 'form_start' => 2])
        ->assertJsonPath('events.targets', [
            'cta_click' => ['hero-start' => 3, 'portfolio-start' => 1],
            'form_start' => ['contact' => 2],
        ])
        ->assertJsonCount(10, 'referrers');

    expect($response->json('referrers.0'))->toBe(['host' => 'www.google.com', 'visits' => 3])
        ->and($response->json('referrers.1'))->toBe(['host' => 'duckduckgo.com', 'visits' => 1])
        ->and(array_keys($response->json()))->toBe(['app', 'date', 'contact_messages', 'visits', 'events', 'referrers', 'follow_ups_due']);
});

it('counts the follow-ups due today, whatever date is asked for', function () {
    ContactMessage::factory()->create(['follow_up_on' => '2026-10-13']);
    ContactMessage::factory()->create(['follow_up_on' => '2026-10-01']);
    ContactMessage::factory()->create(['follow_up_on' => '2026-10-14']);
    ContactMessage::factory()->create(['follow_up_on' => '2026-10-10', 'replied_at' => Carbon::parse('2026-10-11 10:00:00')]);
    ContactMessage::factory()->create(['follow_up_on' => '2026-10-10', 'replied_at' => Carbon::parse('2026-10-09 10:00:00')]);
    ContactMessage::factory()->create(['follow_up_on' => '2026-10-10', 'status' => ContactMessage::STATUS_IGNORED]);
    ContactMessage::factory()->create();

    $this->withToken('stats-secret')
        ->getJson('/api/stats/daily?date=2026-10-01')
        ->assertOk()
        ->assertJsonPath('follow_ups_due', 3);
});

it('defaults to yesterday in Europe/London', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-13 00:30:00', 'Europe/London'));

    $this->withToken('stats-secret')
        ->getJson('/api/stats/daily')
        ->assertOk()
        ->assertJsonPath('date', '2026-10-12');
});

it('returns the kept daily totals once the visit rows are pruned', function () {
    DailyVisitTotal::create(['date' => '2026-06-01', 'human_visits' => 48, 'unique_visitors' => 31]);

    $this->withToken('stats-secret')
        ->getJson('/api/stats/daily?date=2026-06-01')
        ->assertOk()
        ->assertJsonPath('visits', ['human' => 48, 'unique' => 31]);
});

it('gives 401 for a missing or wrong token', function (?string $token) {
    $request = $token === null ? $this : $this->withToken($token);

    $request->getJson('/api/stats/daily')->assertUnauthorized();
})->with([
    'missing' => [null],
    'wrong' => ['not-the-secret'],
]);

it('is off when no stats token is set', function () {
    config(['services.stats.token' => null]);

    $this->withToken('anything')
        ->getJson('/api/stats/daily')
        ->assertNotFound();
});

it('rejects a malformed date', function () {
    $this->withToken('stats-secret')
        ->getJson('/api/stats/daily?date=12-10-2026')
        ->assertUnprocessable();
});

it('is throttled to 30 requests a minute', function () {
    foreach (range(1, 30) as $attempt) {
        $this->withToken('stats-secret')->getJson('/api/stats/daily')->assertOk();
    }

    $this->withToken('stats-secret')->getJson('/api/stats/daily')->assertTooManyRequests();
});
