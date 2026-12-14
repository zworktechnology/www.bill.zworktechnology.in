<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserSessions
{
    public function __construct(private readonly TrustedDevices $trusted) {}

    /**
     * Sign the user out everywhere except (optionally) the current session:
     * deletes their database sessions, rotates the remember-me token and forgets
     * remembered devices (keeping this browser's when its session is kept).
     */
    public function revoke(User $user, ?string $keepSessionId = null): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->when($keepSessionId, fn ($q) => $q->where('id', '!=', $keepSessionId))
                ->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
        $this->trusted->forgetAll($user, keepCurrent: $keepSessionId !== null);
    }
}
