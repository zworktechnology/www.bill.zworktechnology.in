<?php

namespace App\Services\Auth;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * "Remember this device": after a successful WhatsApp code, the browser gets a
 * cookie that lets the same user skip the code (never the password) for
 * config('otp.remember_device_days') days.
 *
 * Cookie value is "selector:validator". Only a SHA-256 of the validator is
 * stored, so a database leak cannot be turned into working cookies. The cookie
 * itself is also encrypted by Laravel, HTTP-only, and Secure on HTTPS.
 */
class TrustedDevices
{
    public const COOKIE = 'zw_trusted_device';

    /** Always the request being handled now (this object may outlive one request). */
    private function request(): Request
    {
        return request();
    }

    public function days(): int
    {
        return (int) config('otp.remember_device_days', 15);
    }

    public function remember(User $user): void
    {
        $selector = Str::random(24);
        $validator = Str::random(48);

        TrustedDevice::create([
            'user_id' => $user->id,
            'selector' => $selector,
            'token_hash' => hash('sha256', $validator),
            'user_agent' => Str::limit((string) $this->request()->userAgent(), 250, ''),
            'ip_address' => $this->request()->ip(),
            'last_used_at' => now(),
            'expires_at' => now()->addDays($this->days()),
        ]);

        Cookie::queue(Cookie::make(
            self::COOKIE,
            $selector.':'.$validator,
            $this->days() * 24 * 60,
            config('session.path', '/'),
            config('session.domain'),
            config('session.secure'),
            true,
            false,
            config('session.same_site', 'lax'),
        ));
    }

    /** Is this browser trusted for this user? */
    public function check(User $user): bool
    {
        $device = $this->fromCookie();

        if (! $device || $device->user_id !== $user->id) {
            return false;
        }

        $device->forceFill(['last_used_at' => now(), 'ip_address' => $this->request()->ip()])->save();

        return true;
    }

    /**
     * Forget every remembered browser of the user, optionally keeping the one
     * making this request.
     */
    public function forgetAll(User $user, bool $keepCurrent = false): int
    {
        $keep = $keepCurrent ? $this->fromCookie() : null;

        $deleted = TrustedDevice::where('user_id', $user->id)
            ->when($keep && $keep->user_id === $user->id, fn ($q) => $q->whereKeyNot($keep->id))
            ->delete();

        if (! $keepCurrent) {
            Cookie::queue(Cookie::forget(self::COOKIE, config('session.path', '/'), config('session.domain')));
        }

        return $deleted;
    }

    public function count(User $user): int
    {
        return TrustedDevice::where('user_id', $user->id)->where('expires_at', '>', now())->count();
    }

    public function currentIsTrusted(User $user): bool
    {
        $device = $this->fromCookie();

        return $device !== null && $device->user_id === $user->id;
    }

    private function fromCookie(): ?TrustedDevice
    {
        $raw = $this->request()->cookie(self::COOKIE);

        if (! is_string($raw) || ! preg_match('/^([A-Za-z0-9]{24}):([A-Za-z0-9]{48})$/', $raw, $m)) {
            return null;
        }

        $device = TrustedDevice::where('selector', $m[1])->first();

        if (! $device || ! hash_equals($device->token_hash, hash('sha256', $m[2]))) {
            return null;
        }

        if ($device->expires_at->isPast()) {
            $device->delete();

            return null;
        }

        return $device;
    }
}
