<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(RefreshDatabase::class);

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

it('signs an admin in and sends them to the content pages', function () {
    $admin = adminWithPassword();

    Livewire::test('pages::admin.login')
        ->set('email', 'owner@example.com')
        ->set('password', 'correct horse battery')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.products.index'));

    $this->assertAuthenticatedAs($admin);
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
    adminWithPassword();
    RateLimiter::clear('admin-login|owner@example.com|127.0.0.1');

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
