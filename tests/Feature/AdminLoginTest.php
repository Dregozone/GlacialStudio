<?php

use App\Mail\AdminLoginCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
});

/**
 * Pass the password step and return the code that was emailed.
 */
function signInWithPassword(bool $remember = false): string
{
    Livewire::test('pages::admin.login')
        ->set('email', 'owner@example.com')
        ->set('password', 'correct horse battery')
        ->set('remember', $remember)
        ->call('login')
        ->assertHasNoErrors();

    return Mail::sent(AdminLoginCode::class)->last()->code;
}

function adminWithPassword(string $password = 'correct horse battery'): User
{
    return User::factory()->create([
        'email' => 'owner@example.com',
        'password' => $password,
        'is_admin' => true,
    ]);
}

it('shows the sign in page to guests, without letting search engines or referrers see it', function () {
    $this->get(route('admin.login'))
        ->assertSuccessful()
        ->assertSee('Admin sign in')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<meta name="referrer" content="no-referrer">', false);
});

it('emails a one-time code after the right password, without signing in yet', function () {
    $admin = adminWithPassword();

    Livewire::test('pages::admin.login')
        ->set('email', 'owner@example.com')
        ->set('password', 'correct horse battery')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.login.verify'));

    $this->assertGuest();

    $admin->refresh();

    expect($admin->login_code)->not->toBeNull()
        ->and($admin->login_code_expires_at->between(now()->addMinutes(9), now()->addMinutes(10)))->toBeTrue();

    Mail::assertSent(AdminLoginCode::class, function (AdminLoginCode $mail) use ($admin): bool {
        expect($mail->code)->toMatch('/^\d{6}$/')
            ->and($admin->login_code)->not->toBe($mail->code)
            ->and(Hash::check($mail->code, $admin->login_code))->toBeTrue()
            ->and($mail->render())->toContain($mail->code);

        return $mail->hasTo('owner@example.com');
    });
});

it('signs the admin in with the emailed code and sends them to the inbox', function () {
    $admin = adminWithPassword();
    $code = signInWithPassword();

    Livewire::test('pages::admin.verify-login')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.messages.index'));

    $this->assertAuthenticatedAs($admin);

    expect($admin->fresh()->login_code)->toBeNull();
});

it('rejects a wrong code', function () {
    adminWithPassword();
    $code = signInWithPassword();

    Livewire::test('pages::admin.verify-login')
        ->set('code', $code === '000000' ? '111111' : '000000')
        ->call('verify')
        ->assertHasErrors('code');

    $this->assertGuest();
});

it('rejects an expired code', function () {
    adminWithPassword();
    $code = signInWithPassword();

    $this->travel(11)->minutes();

    Livewire::test('pages::admin.verify-login')
        ->set('code', $code)
        ->call('verify')
        ->assertHasErrors('code')
        ->assertSee('wrong or has expired');

    $this->assertGuest();
});

it('only lets a code be used once', function () {
    $admin = adminWithPassword();
    $code = signInWithPassword();

    expect($admin->fresh()->consumeLoginCode($code))->toBeTrue()
        ->and($admin->fresh()->consumeLoginCode($code))->toBeFalse();
});

it('makes the admin start again after five wrong codes', function () {
    $admin = adminWithPassword();
    $code = signInWithPassword();
    $wrongCode = $code === '123456' ? '654321' : '123456';

    $component = Livewire::test('pages::admin.verify-login');

    foreach (range(1, 4) as $attempt) {
        $component->set('code', $wrongCode)->call('verify')->assertHasErrors('code');
    }

    $component->set('code', $wrongCode)->call('verify')->assertRedirect(route('admin.login'));

    expect($admin->fresh()->login_code)->toBeNull()
        ->and(session()->has('admin_login_pending'))->toBeFalse();

    $this->assertGuest();
});

it('sends people who have not entered a password back to sign in', function () {
    $this->get(route('admin.login.verify'))->assertRedirect(route('admin.login'));
});

it('emails a new code at most once a minute', function () {
    adminWithPassword();
    signInWithPassword();

    Livewire::test('pages::admin.verify-login')
        ->call('resend')
        ->assertSee('A new code is on its way')
        ->call('resend')
        ->assertSee('A code was sent recently');

    Mail::assertSent(AdminLoginCode::class, 2);
});

it('keeps the admin signed in when they ask to be remembered', function () {
    $admin = adminWithPassword();
    $code = signInWithPassword(remember: true);

    Livewire::test('pages::admin.verify-login')->set('code', $code)->call('verify');

    $this->assertAuthenticatedAs($admin);

    expect($admin->fresh()->remember_token)->not->toBeNull();
});

it('rejects a wrong password', function () {
    adminWithPassword();

    Livewire::test('pages::admin.login')
        ->set('email', 'owner@example.com')
        ->set('password', 'wrong password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

it('does not sign in users who are not admins', function () {
    User::factory()->create(['email' => 'someone@example.com', 'password' => 'their password', 'is_admin' => false]);

    Livewire::test('pages::admin.login')
        ->set('email', 'someone@example.com')
        ->set('password', 'their password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

it('locks out repeated failed sign-ins', function () {
    $admin = adminWithPassword();
    RateLimiter::clear("admin-login|{$admin->id}|127.0.0.1");

    $component = Livewire::test('pages::admin.login')->set('email', 'owner@example.com');

    foreach (range(1, 5) as $attempt) {
        $component->set('password', 'wrong password')->call('login');
    }

    $component->set('password', 'correct horse battery')
        ->call('login')
        ->assertHasErrors('email')
        ->assertSee('Too many sign-in attempts');

    $this->assertGuest();
});

it('counts failed sign-ins per account, not per spelling of the email', function () {
    $admin = adminWithPassword();

    foreach (range(1, 5) as $attempt) {
        Livewire::test('pages::admin.login')
            ->set('email', 'owner@example.com')
            ->set('password', 'wrong password')
            ->call('login');
    }

    // SQLite has no accent-insensitive collation, so a new address stands in for a second
    // spelling that the production database would match to the same account.
    $admin->update(['email' => 'second@example.com']);

    Livewire::test('pages::admin.login')
        ->set('email', 'second@example.com')
        ->set('password', 'correct horse battery')
        ->call('login')
        ->assertSee('Too many sign-in attempts');

    Mail::assertNothingSent();
});

it('signs the admin out', function () {
    $this->actingAs(adminWithPassword())
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin.login'));

    $this->assertGuest();
});

it('sets an admin password from the command line', function () {
    $admin = adminWithPassword('old password value');

    $this->artisan('admin:password', ['email' => 'owner@example.com'])
        ->expectsQuestion('New password', 'a brand new password')
        ->assertExitCode(0);

    expect(Hash::check('a brand new password', $admin->fresh()->password))->toBeTrue();
});

it('refuses to set a password for someone who is not an admin', function () {
    User::factory()->create(['email' => 'someone@example.com', 'is_admin' => false]);

    $this->artisan('admin:password', ['email' => 'someone@example.com'])->assertExitCode(1);
});
