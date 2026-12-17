<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Minutes an emailed sign-in code stays valid.
     */
    public const LOGIN_CODE_MINUTES = 10;

    /**
     * Bcrypt hash checked when no matching admin exists, so a wrong email takes as long to reject as a wrong password.
     */
    public const TIMING_FALLBACK_HASH = '$2y$12$bjNp0eT8iq8BlOWK9oXcT.UBRfnkWR2Q3klBJAj6kNILfNVGNr5IG';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'identifier',
        'token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'token',
        'login_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'login_code_expires_at' => 'datetime',
        ];
    }

    /**
     * Make a new 6-digit sign-in code, store only its hash with a 10-minute expiry, and return it to be emailed.
     */
    public function issueLoginCode(): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->forceFill([
            'login_code' => Hash::make($code),
            'login_code_expires_at' => now()->addMinutes(self::LOGIN_CODE_MINUTES),
        ])->save();

        return $code;
    }

    /**
     * Check a sign-in code. A correct, unexpired code is used up so it can't be used again.
     */
    public function consumeLoginCode(string $code): bool
    {
        $isValid = $this->login_code !== null
            && $this->login_code_expires_at?->isFuture() === true
            && Hash::check($code, $this->login_code);

        if ($isValid) {
            $this->clearLoginCode();
        }

        return $isValid;
    }

    /**
     * Forget any outstanding sign-in code.
     */
    public function clearLoginCode(): void
    {
        $this->forceFill(['login_code' => null, 'login_code_expires_at' => null])->save();
    }
}
