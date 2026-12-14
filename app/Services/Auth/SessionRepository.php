<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\UserAgent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads and ends a user's database sessions.
 *
 * Raw session ids are bearer secrets (they ARE the cookie value), so they never
 * reach the page: each session is addressed by a short keyed hash instead.
 */
class SessionRepository
{
    public function supported(): bool
    {
        return config('session.driver') === 'database';
    }

    /**
     * @return Collection<int, object{key: string, current: bool, ip: ?string, device: UserAgent, last_active: CarbonImmutable}>
     */
    public function forUser(User $user, string $currentId): Collection
    {
        if (! $this->supported()) {
            return collect();
        }

        $lifetime = (int) config('session.lifetime');

        return $this->table()
            ->where('user_id', $user->getKey())
            ->where('last_activity', '>=', now()->subMinutes($lifetime)->getTimestamp())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($row) => (object) [
                'key' => $this->key($row->id),
                'current' => hash_equals($row->id, $currentId),
                'ip' => $row->ip_address,
                'device' => UserAgent::parse($row->user_agent),
                'last_active' => CarbonImmutable::createFromTimestamp($row->last_activity),
            ])
            ->sortByDesc('current')
            ->values();
    }

    /** Ends one of the user's sessions by its public key. Returns false if not found or current. */
    public function destroy(User $user, string $key, string $currentId): bool
    {
        $target = $this->table()
            ->where('user_id', $user->getKey())
            ->pluck('id')
            ->first(fn ($id) => hash_equals($this->key($id), $key));

        if (! $target || hash_equals($target, $currentId)) {
            return false;
        }

        return $this->table()->where('id', $target)->delete() === 1;
    }

    /** Ends every session of the user except the current one. Returns how many ended. */
    public function destroyOthers(User $user, string $currentId): int
    {
        return $this->table()
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $currentId)
            ->delete();
    }

    public function key(string $sessionId): string
    {
        return substr(hash_hmac('sha256', $sessionId, config('app.key')), 0, 16);
    }

    private function table(): Builder
    {
        return DB::connection(config('session.connection'))->table(config('session.table', 'sessions'));
    }
}
