<?php

use App\Mail\AdminLoginCode;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Enter your code')] class extends Component
{
    /**
     * Wrong codes allowed for one sign-in before the admin has to start again.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Seconds to wait between emailing new codes.
     */
    public const RESEND_SECONDS = 60;

    /**
     * Session key holding the admin who has passed the password step (shared with the sign in page).
     */
    public const PENDING_SESSION_KEY = 'admin_login_pending';

    #[Validate('required|string|digits:6')]
    public string $code = '';

    public ?string $notice = null;

    /**
     * Only someone who has just passed the password step can enter a code.
     */
    public function mount(): void
    {
        if ($this->pendingAdmin() === null) {
            $this->redirectRoute('admin.login');
        }
    }

    /**
     * Check the emailed code and finish signing the admin in.
     */
    public function verify(): void
    {
        $this->code = preg_replace('/\D/', '', $this->code) ?? '';
        $this->validate();

        $admin = $this->pendingAdmin();

        if ($admin === null) {
            $this->redirectRoute('admin.login');

            return;
        }

        $throttleKey = "admin-login-code|{$admin->id}";

        if (! $admin->consumeLoginCode($this->code)) {
            RateLimiter::hit($throttleKey, 15 * 60);

            if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
                $admin->clearLoginCode();
                RateLimiter::clear($throttleKey);
                session()->forget(self::PENDING_SESSION_KEY);
                session()->flash('login_error', 'Too many wrong codes. Sign in again to get a new one.');

                $this->redirectRoute('admin.login');

                return;
            }

            throw ValidationException::withMessages([
                'code' => 'That code is wrong or has expired.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $remember = (bool) session(self::PENDING_SESSION_KEY.'.remember', false);
        session()->forget(self::PENDING_SESSION_KEY);

        Auth::login($admin, $remember);
        session()->regenerate();

        $this->redirectIntended(route('admin.messages.index'));
    }

    /**
     * Email a fresh code, at most once a minute.
     */
    public function resend(): void
    {
        $admin = $this->pendingAdmin();

        if ($admin === null) {
            $this->redirectRoute('admin.login');

            return;
        }

        $throttleKey = "admin-login-code-resend|{$admin->id}";

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $this->notice = 'A code was sent recently. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.';

            return;
        }

        RateLimiter::hit($throttleKey, self::RESEND_SECONDS);
        Mail::to($admin->email)->send(new AdminLoginCode($admin, $admin->issueLoginCode()));

        $this->notice = 'A new code is on its way. Only the newest code works.';
    }

    /**
     * The admin waiting to enter their code, if they are still an admin.
     */
    private function pendingAdmin(): ?User
    {
        $userId = session(self::PENDING_SESSION_KEY.'.user_id');

        if ($userId === null) {
            return null;
        }

        return User::query()->whereKey($userId)->where('is_admin', true)->first();
    }
};

?>

<div class="max-w-sm mx-auto mt-16">
    <h1 class="text-2xl font-display font-bold text-white mb-2">Check your email</h1>
    <p class="text-sm text-glacier-300 mb-6">We've emailed you a 6-digit code. It expires in {{ User::LOGIN_CODE_MINUTES }} minutes.</p>

    @if ($notice)
        <p class="mb-4 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-glacier-200" role="status">{{ $notice }}</p>
    @endif

    <form wire:submit="verify" class="glass-card p-6 space-y-5" novalidate>
        <div>
            <label for="code" class="block text-sm text-glacier-300 mb-1">Sign-in code</label>
            <input wire:model="code" id="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus
                @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 tracking-[0.5em] text-lg">
            @error('code') <p id="code-error" class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn-primary w-full">Sign in</button>
    </form>

    <div class="mt-4 flex items-center justify-between text-sm">
        <button type="button" wire:click="resend" class="text-glacier-300 hover:text-white">Send a new code</button>
        <a href="{{ route('admin.login') }}" class="text-glacier-400 hover:text-white">Start again</a>
    </div>
</div>
