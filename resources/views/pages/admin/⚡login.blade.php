<?php

use App\Mail\AdminLoginCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Sign in')] class extends Component
{
    /**
     * Failed sign-ins allowed per account and IP address each minute.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Session key holding the admin who has passed the password step and still needs to enter their emailed code.
     */
    public const PENDING_SESSION_KEY = 'admin_login_pending';

    #[Validate('required|string|email|max:255')]
    public string $email = '';

    #[Validate('required|string|max:255')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Check the admin's password, throttling repeated failures, then email them a one-time code to finish signing in.
     */
    public function login(): void
    {
        $this->validate();

        $admin = User::query()->where('email', $this->email)->where('is_admin', true)->first();

        // Counted per account, because the database can match several spellings of an email to one admin
        $throttleKey = 'admin-login|'.($admin->id ?? Str::lower($this->email)).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        $passwordMatches = Hash::check($this->password, $admin->password ?? User::TIMING_FALLBACK_HASH);

        if ($admin === null || ! $passwordMatches) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'These details don\'t match an admin account.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Mail::to($admin->email)->send(new AdminLoginCode($admin, $admin->issueLoginCode()));

        session()->put(self::PENDING_SESSION_KEY, ['user_id' => $admin->id, 'remember' => $this->remember]);

        $this->redirectRoute('admin.login.verify');
    }
};

?>

<div class="max-w-sm mx-auto mt-16">
    <h1 class="text-2xl font-display font-bold text-white mb-2">Admin sign in</h1>
    <p class="text-sm text-glacier-300 mb-6">After your password, we'll email you a one-time code.</p>

    @if (session('login_error'))
        <p class="mb-4 rounded-lg border border-red-500/20 bg-red-500/10 px-3 py-2 text-sm text-red-300" role="alert">{{ session('login_error') }}</p>
    @endif

    <form wire:submit="login" class="glass-card p-6 space-y-5" novalidate>
        <div>
            <label for="email" class="block text-sm text-glacier-300 mb-1">Email</label>
            <input wire:model="email" id="email" type="email" autocomplete="username" required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2">
            @error('email') <p id="email-error" class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm text-glacier-300 mb-1">Password</label>
            <input wire:model="password" id="password" type="password" autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2">
            @error('password') <p id="password-error" class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-glacier-300">
            <input wire:model="remember" type="checkbox"> Keep me signed in
        </label>

        <button type="submit" class="btn-primary w-full">Sign in</button>
    </form>
</div>
