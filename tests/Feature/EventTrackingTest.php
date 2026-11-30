<?php

use App\Enums\PageEventName;
use App\Models\BannedIpAddress;
use App\Models\ContactMessage;
use App\Models\PageEvent;
use App\Models\PageVisit;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const EVENT_USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15';

const EVENT_VISITOR_IP = '198.51.100.7';

/**
 * Send an event beacon as a browser on this site would, with any header overridden (null removes it).
 *
 * @param  array<string, mixed>  $payload
 * @param  array<string, string|null>  $headers
 */
function sendEvent(array $payload = [], array $headers = []): TestResponse
{
    $headers = array_filter(array_merge([
        'User-Agent' => EVENT_USER_AGENT,
        'Accept-Language' => 'en-GB,en;q=0.9',
        'Origin' => 'http://localhost',
    ], $headers), fn (?string $value): bool => $value !== null);

    return test()
        ->flushHeaders()
        ->withServerVariables(['REMOTE_ADDR' => EVENT_VISITOR_IP])
        ->withHeaders($headers)
        ->post(route('visits.event'), array_merge([
            'token' => PageVisit::issueBeaconToken(),
            'name' => 'cta_click',
            'target' => 'hero-start',
            'path' => '/',
        ], $payload));
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00', 'Europe/London'));
});

it('stores an event from a human, same-origin request with a valid token', function () {
    sendEvent(['name' => 'product_click', 'target' => 'scribe-mes', 'path' => '/products/scribe-mes'])->assertNoContent();

    expect(PageEvent::query()->sole())
        ->date->toBe('2026-11-30')
        ->name->toBe(PageEventName::ProductClick)
        ->target->toBe('scribe-mes')
        ->path->toBe('/products/scribe-mes')
        ->visitor_hash->toBe(PageVisit::visitorHash(EVENT_VISITOR_IP, EVENT_USER_AGENT));
});

it('drops events that fail the human checks, always with 204', function (array $payload, array $headers) {
    sendEvent($payload, $headers)->assertNoContent();

    expect(PageEvent::query()->count())->toBe(0);
})->with([
    'missing token' => [['token' => null], []],
    'forged token' => [['token' => '123.abc'], []],
    'other origin' => [[], ['Origin' => 'https://evil.example']],
    'bot user agent' => [[], ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']],
    'headless browser' => [[], ['User-Agent' => 'Mozilla/5.0 HeadlessChrome/141.0.0.0']],
    'no Accept-Language' => [[], ['Accept-Language' => '']],
]);

it('drops events from flagged and banned visitors', function () {
    PageVisit::flagAsBot(EVENT_VISITOR_IP);
    sendEvent()->assertNoContent();

    Carbon::setTestNow(Carbon::parse('2026-12-01 12:00:00', 'Europe/London'));
    BannedIpAddress::query()->create(['ip_address' => EVENT_VISITOR_IP, 'reason' => 'spam']);
    sendEvent()->assertNoContent();

    expect(PageEvent::query()->count())->toBe(0);
});

it('drops unknown event names and form submits sent from the browser', function (string $name) {
    sendEvent(['name' => $name])->assertNoContent();

    expect(PageEvent::query()->count())->toBe(0);
})->with(['page_view', 'purchase', '', 'form_submit']);

it('keeps the target short and plain', function () {
    sendEvent(['target' => '<script>alert(1)</script>'.str_repeat('a', 200)])->assertNoContent();

    expect(PageEvent::query()->sole()->target)
        ->toHaveLength(100)
        ->not->toContain('<');
});

it('records a form submit server-side when a message is saved', function () {
    Http::fake([TurnstileVerifier::SITEVERIFY_URL => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'localhost'])]);
    config(['honeypot.amount_of_seconds' => -10]);

    $this->post(route('contact.submit'), [
        'name' => 'Lead', 'email' => 'lead@example.com', 'message' => 'Hi', 'cf-turnstile-response' => 'token',
    ]);

    Livewire::test('contact')
        ->set('name', 'Lead')
        ->set('email', 'lead@example.com')
        ->set('message', 'Hi again')
        ->set('cfTurnstileResponse', 'token')
        ->call('submit');

    expect(ContactMessage::query()->count())->toBe(2)
        ->and(PageEvent::query()->where('name', PageEventName::FormSubmit)->where('target', 'contact')->count())->toBe(2);
});

it('stores only the referrer host, and ignores self-referrals', function (?string $referrer, ?string $expectedHost) {
    test()->withServerVariables(['REMOTE_ADDR' => EVENT_VISITOR_IP])
        ->withHeaders(['User-Agent' => EVENT_USER_AGENT, 'Accept-Language' => 'en-GB', 'Origin' => 'http://localhost'])
        ->post(route('visits.beacon'), ['token' => PageVisit::issueBeaconToken(), 'path' => '/', 'referrer' => $referrer])
        ->assertNoContent();

    expect(PageVisit::query()->sole()->referrer_host)->toBe($expectedHost);
})->with([
    'search engine' => ['https://www.Google.com/search?q=glacial+studio&secret=1', 'www.google.com'],
    'self-referral' => ['http://localhost/meet-the-owner', null],
    'none' => ['', null],
    'not a web URL' => ['javascript:alert(1)', null],
]);

it('marks the CTAs, product links and contact form for tracking', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('data-track="cta" data-track-target="hero-start"')
        ->toContain('data-track="cta" data-track-target="portfolio-start"')
        ->toContain('data-track-target="service-web-application-development"')
        ->toContain('data-track="product" data-track-target="scribe-mes"')
        ->toContain('data-track-form="contact"')
        ->toContain('<meta name="gs-event-beacon" content="/e"');
});

it('sets no cookies and stores no IP address for events', function () {
    $response = sendEvent();

    expect($response->headers->getCookies())->toBe([])
        ->and(Schema::getColumnListing('page_events'))->not->toContain('ip_address')
        ->and(PageEvent::query()->sole()->toArray())->not->toContain(EVENT_VISITOR_IP);
});

it('prunes events with the visit retention', function () {
    PageEvent::factory()->on('2026-08-01')->create();
    PageEvent::factory()->on('2026-11-29')->create();

    $this->artisan('visits:prune')->assertSuccessful();

    expect(PageEvent::query()->pluck('date')->all())->toBe(['2026-11-29']);
});

it('sets no cookies on the visit beacon either', function () {
    $response = test()->withServerVariables(['REMOTE_ADDR' => EVENT_VISITOR_IP])
        ->withHeaders(['User-Agent' => EVENT_USER_AGENT, 'Accept-Language' => 'en-GB', 'Origin' => 'http://localhost'])
        ->post(route('visits.beacon'), ['token' => PageVisit::issueBeaconToken(), 'path' => '/']);

    expect($response->headers->getCookies())->toBe([]);
});
