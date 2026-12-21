<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class AdminMessageController extends Controller
{
    /**
     * When the token-in-the-URL API was deprecated, sent in its Deprecation header (RFC 9745).
     */
    public const LEGACY_DEPRECATED_ON = '2026-12-17';

    /**
     * Contact messages as JSON, for an admin's API token sent as "Authorization: Bearer <token>".
     */
    public function index(Request $request): JsonResponse
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '' || $this->adminForToken($token) === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json($this->messages());
    }

    /**
     * The old API with the identifier and token in the URL. Kept for one release so callers (e.g. Life OS) can move to
     * GET /api/messages with a Bearer token; every response says so in its Deprecation and Link headers.
     */
    public function legacyIndex(string $identifier, string $token): JsonResponse
    {
        $admin = User::query()->where('identifier', $identifier)->first();
        $tokenMatches = Hash::check($token, is_string($admin?->token) ? $admin->token : User::TIMING_FALLBACK_HASH);

        abort_if($admin === null || ! $admin->is_admin || ! $tokenMatches, 403);

        return response()
            ->json($this->messages())
            ->header('Deprecation', '@'.Carbon::parse(self::LEGACY_DEPRECATED_ON, 'UTC')->timestamp)
            ->header('Link', '<'.url('/api/messages').'>; rel="successor-version"');
    }

    /**
     * The admin whose hashed API token matches, if any.
     */
    private function adminForToken(string $token): ?User
    {
        $admins = User::query()->where('is_admin', true)->whereNotNull('token')->get();

        if ($admins->isEmpty()) {
            Hash::check($token, User::TIMING_FALLBACK_HASH);

            return null;
        }

        return $admins->first(fn (User $admin): bool => Hash::check($token, $admin->token));
    }

    /**
     * Every contact message, newest first.
     *
     * @return Collection<int, ContactMessage>
     */
    private function messages(): Collection
    {
        return ContactMessage::query()
            ->select([
                'id', 'name', 'email', 'message', 'project_type', 'budget', 'timeline', 'referral_source', 'status',
                'notes', 'follow_up_on', 'replied_at', 'created_at', 'updated_at',
            ])
            ->latest()
            ->get();
    }
}
