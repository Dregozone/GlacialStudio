<?php

use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('gives the hero heading a stable accessible name and hides the rotating word', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('aria-label="We build extraordinary digital experiences"', false)
        ->assertSee('<span class="block mt-2" aria-hidden="true"', false)
        ->assertSee("matchMedia('(prefers-reduced-motion: reduce)')", false)
        ->assertDontSee('aria-live="polite"', false);
});

it('renders the final counter values for assistive tech and without JavaScript', function () {
    Livewire::test('hero2')
        ->assertSeeHtml('<span class="sr-only">5%</span>')
        ->assertSeeHtml('<span class="sr-only">100%</span>')
        ->assertSeeHtml('<span x-text="current">5</span>')
        ->assertSeeHtml('<span x-text="current">100</span>');
});

it('reports the mobile menu state and lets Escape close it', function () {
    Livewire::test('header')
        ->assertSeeHtml('aria-controls="mobile-menu"')
        ->assertSeeHtml('aria-expanded="false"')
        ->assertSeeHtml(':aria-expanded="mobileMenuOpen.toString()"')
        ->assertSeeHtml('@keydown.escape.window=')
        ->assertSeeHtml('id="mobile-menu"');
});

it('gives every public page a skip link target outside the header and footer', function (string $path) {
    $html = $this->get($path)->assertSuccessful()->getContent();

    expect($html)->toContain('href="#main-content"')
        ->and(substr_count($html, 'id="main-content"'))->toBe(1)
        ->and(strpos($html, 'role="contentinfo"'))->toBeGreaterThan(strpos($html, '</main>'))
        ->and(strpos($html, '<header'))->toBeLessThan(strpos($html, '<main'));
})->with(['/', '/meet-the-owner', '/privacy-policy', '/terms-of-service']);

it('links contact form errors to their fields and announces the summary', function () {
    Http::fake([
        TurnstileVerifier::SITEVERIFY_URL => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'localhost'], 200),
    ]);
    config(['honeypot.amount_of_seconds' => -10]);

    Livewire::test('contact')
        ->set('name', '')
        ->set('email', 'not-an-email')
        ->set('message', '')
        ->set('cfTurnstileResponse', 'test-turnstile-token')
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'message'])
        ->assertSet('submissionAttempts', 1)
        ->assertSeeHtml('aria-invalid="true" aria-describedby="contact-name-error"')
        ->assertSeeHtml('<p id="contact-name-error"')
        ->assertSeeHtml('aria-invalid="true" aria-describedby="contact-email-error"')
        ->assertSeeHtml('<p id="contact-email-error"')
        ->assertSeeHtml('aria-invalid="true" aria-describedby="contact-message-error"')
        ->assertSeeHtml('<p id="contact-message-error"')
        ->assertSeeHtml('wire:key="contact-error-summary-1"')
        ->assertSeeHtml('role="alert"');
});

it('does not mark fields invalid before the form is submitted', function () {
    Livewire::test('contact')
        ->assertDontSeeHtml('aria-invalid')
        ->assertDontSeeHtml('contact-error-summary');
});
