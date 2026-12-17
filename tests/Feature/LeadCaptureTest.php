<?php

use App\Enums\BudgetBand;
use App\Enums\ProjectTimeline;
use App\Enums\ProjectType;
use App\Mail\ContactMessageReceived;
use App\Mail\NewContactMessage;
use App\Models\BannedIpAddress;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Honeypot\Exceptions\SpamException;
use Spatie\Honeypot\SpamProtection;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.admin_notify.email' => 'admin@example.com',
        'honeypot.amount_of_seconds' => -10,
        'studio.available_from' => null,
        'studio.booking_url' => null,
    ]);
    Mail::fake();
    Http::fake([
        TurnstileVerifier::SITEVERIFY_URL => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'localhost'], 200),
    ]);
});

it('words the hero, portfolio and contact section consistently for each availability', function (string $availability, string $heroAndPortfolioCta, string $portfolioCta, string $banner, string $formHeading) {
    config(['studio.availability' => $availability]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain($heroAndPortfolioCta)
        ->toContain($portfolioCta)
        ->toContain($banner)
        ->toContain($formHeading)
        ->toContain('data-availability="'.$availability.'"')
        ->not->toContain('Currently Unavailable');
})->with([
    'available' => ['available', 'Start Your Project', 'Get Started Today', 'Taking new projects', 'Tell Me About Your Project'],
    'limited' => ['limited', 'Start Your Project', 'Get Started Today', 'Limited availability', 'Tell Me About Your Project'],
    'waitlist' => ['waitlist', 'Join the Waitlist', 'Join the Waitlist', 'Currently fully booked', 'Join the Waitlist'],
]);

it('shows the waitlist date when one is set', function () {
    config(['studio.availability' => 'waitlist', 'studio.available_from' => 'March 2027']);

    $this->get(route('home'))
        ->assertSee('Booked until March 2027')
        ->assertSee("Tell me about your project and I'll be in touch");
});

it('falls back to the waitlist for an unknown availability', function () {
    config(['studio.availability' => 'on-holiday']);

    $this->get(route('home'))->assertSee('data-availability="waitlist"', false);
});

it('saves the qualifying fields through the no-JavaScript form', function () {
    $this->post(route('contact.submit'), [
        'name' => 'Fallback User',
        'email' => 'fallback@example.com',
        'message' => 'Hello',
        'project_type' => 'online-shop',
        'budget' => '3k-10k',
        'timeline' => 'asap',
        'referral_source' => ' <b>A friend</b> ',
        'cf-turnstile-response' => 'token',
    ])->assertRedirect(route('home'));

    expect(ContactMessage::query()->sole())
        ->project_type->toBe(ProjectType::OnlineShop)
        ->budget->toBe(BudgetBand::ThreeToTenThousand)
        ->timeline->toBe(ProjectTimeline::Asap)
        ->referral_source->toBe('A friend');
});

it('saves the qualifying fields through Livewire', function () {
    Livewire::test('contact')
        ->set('name', 'Livewire User')
        ->set('email', 'livewire@example.com')
        ->set('message', 'Hello')
        ->set('projectType', 'web-application')
        ->set('budget', 'not-sure')
        ->set('timeline', 'flexible')
        ->set('referralSource', 'Google')
        ->set('cfTurnstileResponse', 'token')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('projectType', '');

    expect(ContactMessage::query()->sole())
        ->project_type->toBe(ProjectType::WebApplication)
        ->budget->toBe(BudgetBand::NotSure)
        ->timeline->toBe(ProjectTimeline::Flexible)
        ->referral_source->toBe('Google');
});

it('keeps the qualifying fields optional', function () {
    $this->post(route('contact.submit'), [
        'name' => 'Short Form',
        'email' => 'short@example.com',
        'message' => 'Just the basics',
        'cf-turnstile-response' => 'token',
    ])->assertRedirect(route('home'));

    expect(ContactMessage::query()->sole())
        ->project_type->toBeNull()
        ->budget->toBeNull()
        ->timeline->toBeNull()
        ->referral_source->toBeNull();
});

it('rejects values outside the enums on both paths', function () {
    $this->post(route('contact.submit'), [
        'name' => 'Bad',
        'email' => 'bad@example.com',
        'message' => 'Hello',
        'project_type' => 'spaceship',
        'budget' => 'a million',
        'timeline' => 'yesterday',
        'referral_source' => str_repeat('x', 256),
        'cf-turnstile-response' => 'token',
    ])->assertSessionHasErrors(['project_type', 'budget', 'timeline', 'referral_source']);

    Livewire::test('contact')
        ->set('name', 'Bad')
        ->set('email', 'bad@example.com')
        ->set('message', 'Hello')
        ->set('projectType', 'spaceship')
        ->set('cfTurnstileResponse', 'token')
        ->call('submit')
        ->assertHasErrors(['project_type']);

    expect(ContactMessage::query()->count())->toBe(0);
});

it('pre-selects the Scribe MES demo from the URL', function () {
    $this->get(route('home', ['type' => 'scribe-demo']))
        ->assertSuccessful()
        ->assertSee('<option value="scribe-demo" selected>', false);
});

it('shows the qualifying answers in the admin page, API and email', function () {
    $admin = User::factory()->adminAccess('admin-id', 'admin-token')->create();
    $message = ContactMessage::factory()->create([
        'project_type' => ProjectType::ScribeMesDemo,
        'budget' => BudgetBand::OverTenThousand,
        'timeline' => ProjectTimeline::OneToThreeMonths,
        'referral_source' => 'LinkedIn',
    ]);

    $this->actingAs($admin)->get(route('admin.messages.show', $message))
        ->assertSee('Scribe MES demo')
        ->assertSee('£10k+')
        ->assertSee('1–3 months')
        ->assertSee('LinkedIn');

    $this->withToken('admin-token')->getJson('/api/messages')
        ->assertJsonPath('0.project_type', 'scribe-demo')
        ->assertJsonPath('0.budget', '10k-plus')
        ->assertJsonPath('0.timeline', '1-3-months')
        ->assertJsonPath('0.referral_source', 'LinkedIn');

    expect((new NewContactMessage($message))->render())
        ->toContain('Scribe MES demo')
        ->toContain('£10k+')
        ->toContain('LinkedIn');
});

it('thanks the sender with an auto-reply', function () {
    $this->withoutDefer();
    config(['studio.availability' => 'waitlist', 'studio.available_from' => 'March 2027', 'studio.reply_time' => 'within 2 working days']);

    $message = ContactMessage::factory()->create(['email' => 'lead@example.com', 'message' => 'I need a shop']);

    Mail::assertSent(ContactMessageReceived::class, function (ContactMessageReceived $mail) use ($message) {
        $html = $mail->render();

        return $mail->hasTo('lead@example.com')
            && $mail->contactMessage->is($message)
            && str_contains($html, 'within 2 working days')
            && str_contains($html, 'booked until March 2027')
            && str_contains($html, 'I need a shop');
    });
});

it('does not auto-reply to banned IP addresses', function () {
    $this->withoutDefer();
    BannedIpAddress::query()->create(['ip_address' => '127.0.0.1', 'reason' => 'spam']);

    ContactMessage::factory()->create();

    Mail::assertNotSent(ContactMessageReceived::class);
});

it('auto-replies at most once an hour per address', function () {
    $this->withoutDefer();

    ContactMessage::factory()->create(['email' => 'repeat@example.com']);
    ContactMessage::factory()->create(['email' => 'REPEAT@example.com']);

    Mail::assertSent(ContactMessageReceived::class, 1);

    $this->travel(61)->minutes();
    ContactMessage::factory()->create(['email' => 'repeat@example.com']);

    Mail::assertSent(ContactMessageReceived::class, 2);
});

it('stays within the burst limit for auto-replies', function () {
    $this->withoutDefer();

    ContactMessage::factory()->count(8)->create();

    Mail::assertSent(ContactMessageReceived::class, 5);
});

it('never auto-replies to honeypot submissions', function () {
    $this->withoutDefer();
    $this->mock(SpamProtection::class)->shouldReceive('check')->andThrow(SpamException::class);

    Livewire::test('contact')
        ->set('name', 'Spammer')
        ->set('email', 'victim@example.com')
        ->set('message', 'Buy now')
        ->call('submit');

    Mail::assertNothingSent();
});

it('shows the booking button only when a URL is set and work is being accepted', function (string $availability, ?string $bookingUrl, bool $isShown) {
    config(['studio.availability' => $availability, 'studio.booking_url' => $bookingUrl]);

    $response = $this->get(route('home'));

    $isShown
        ? $response->assertSee('Book a 20-minute call')->assertSee('https://cal.example/glacial', false)
        : $response->assertDontSee('Book a 20-minute call');
})->with([
    'available with URL' => ['available', 'https://cal.example/glacial', true],
    'limited with URL' => ['limited', 'https://cal.example/glacial', true],
    'waitlist with URL' => ['waitlist', 'https://cal.example/glacial', false],
    'available without URL' => ['available', null, false],
]);
