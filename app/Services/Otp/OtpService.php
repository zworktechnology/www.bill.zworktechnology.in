<?php

namespace App\Services\Otp;

use App\Enums\OtpPurpose;
use App\Enums\OtpResult;
use App\Mail\OtpCodeMail;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Auth\AuthLogger;
use App\Services\WhatsApp\OtpSender;
use App\Services\WhatsApp\WhatsAppLog;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Issues and verifies one-time codes.
 *
 *  - codes come from random_int() over a look-alike-free alphabet
 *  - delivered by WhatsApp, or by email for the email-change purposes
 *  - only an HMAC of the code is stored (keyed with APP_KEY), bound to user,
 *    purpose and destination (number or email address)
 *  - one live code per user + purpose; issuing a new one burns the old one
 *  - short expiry, per-code attempt limit, resend cool-down and hourly cap
 *  - successful verification consumes the code atomically (single use)
 */
class OtpService
{
    public function __construct(
        private readonly OtpSender $sender,
        private readonly AuthLogger $logger,
    ) {}

    /**
     * @param  string|null  $destination  mobile number or email address; defaults to the user's own
     *
     * @throws OtpThrottledException
     * @throws OtpDeliveryException
     */
    public function send(User $user, OtpPurpose $purpose, ?string $destination = null, ?string $ip = null): void
    {
        $destination = $this->destination($user, $purpose, $destination);

        if (($wait = $this->secondsUntilResend($user, $purpose)) > 0) {
            throw new OtpThrottledException($wait);
        }

        $code = $this->generate();

        $otp = DB::transaction(function () use ($user, $purpose, $destination, $code, $ip) {
            $this->burnLive($user, $purpose);

            return OtpCode::create([
                'user_id' => $user->id,
                'purpose' => $purpose,
                'destination' => $destination,
                'code_hash' => $this->hash($user, $purpose, $destination, $code),
                'expires_at' => now()->addMinutes(config('otp.ttl')),
                'ip_address' => $ip,
            ]);
        });

        try {
            $this->deliver($purpose, $destination, $code, $user, $ip);
        } catch (OtpDeliveryException $e) {
            // Undelivered code must not count against the user's resend allowance.
            $otp->delete();

            throw $e;
        }

        $this->logger->record('otp.sent', $user, ['purpose' => $purpose->value]);
    }

    public function verify(User $user, OtpPurpose $purpose, string $input, ?string $destination = null): OtpResult
    {
        $input = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));

        $otp = $this->live($user, $purpose);

        if (! $otp || $otp->expires_at->isPast()) {
            return OtpResult::Expired;
        }

        // Atomic attempt counter: concurrent guesses cannot exceed the limit.
        $counted = OtpCode::whereKey($otp->id)
            ->whereNull('consumed_at')
            ->where('attempts', '<', config('otp.max_attempts'))
            ->increment('attempts');

        if ($counted === 0) {
            return OtpResult::Locked;
        }

        $destination = $destination !== null ? $this->destination($user, $purpose, $destination) : $otp->destination;
        $expected = $this->hash($user, $purpose, $destination, $input);

        if (strlen($input) === config('otp.length') && hash_equals($otp->code_hash, $expected)) {
            $consumed = OtpCode::whereKey($otp->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);

            return $consumed === 1 ? OtpResult::Valid : OtpResult::Expired;
        }

        if ($otp->attempts + 1 >= config('otp.max_attempts')) {
            $otp->forceFill(['consumed_at' => now()])->save();
            $this->logger->record('otp.locked', $user, ['purpose' => $purpose->value]);

            return OtpResult::Locked;
        }

        $this->logger->record('otp.failed', $user, ['purpose' => $purpose->value]);

        return OtpResult::Invalid;
    }

    public function secondsUntilResend(User $user, OtpPurpose $purpose): int
    {
        $recent = OtpCode::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->where('created_at', '>=', now()->subHour())
            ->orderByDesc('created_at')
            ->pluck('created_at');

        if ($recent->count() >= config('otp.max_sends_per_hour')) {
            return max(1, (int) ceil(now()->diffInSeconds($recent->last()->copy()->addHour(), false)));
        }

        if ($last = $recent->first()) {
            return max(0, (int) ceil(now()->diffInSeconds($last->copy()->addSeconds(config('otp.resend_cooldown')), false)));
        }

        return 0;
    }

    public function invalidate(User $user, OtpPurpose $purpose): void
    {
        $this->burnLive($user, $purpose);
    }

    private function destination(User $user, OtpPurpose $purpose, ?string $value): string
    {
        return $purpose->viaEmail()
            ? mb_strtolower(trim($value ?? $user->email))
            : Phone::toMsisdn($value ?? $user->mobile);
    }

    private function deliver(OtpPurpose $purpose, string $destination, string $code, User $user, ?string $ip): void
    {
        if (! $purpose->viaEmail()) {
            $this->sendWhatsApp($purpose, $destination, $code, $user, $ip);

            return;
        }

        try {
            Mail::to($destination)->send(new OtpCodeMail($code, $purpose, (int) config('otp.ttl')));
        } catch (Throwable $e) {
            report($e);

            throw new OtpDeliveryException('Could not send the email.', previous: $e);
        }
    }

    /** Send by WhatsApp and record the attempt in the WhatsApp log (without the code). */
    private function sendWhatsApp(OtpPurpose $purpose, string $msisdn, string $code, User $user, ?string $ip): void
    {
        app(WhatsAppLog::class)->attempt($user, $purpose->value, $msisdn, $ip, fn () => $this->sender->sendOtp($msisdn, $code));
    }

    private function live(User $user, OtpPurpose $purpose): ?OtpCode
    {
        return OtpCode::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();
    }

    private function burnLive(User $user, OtpPurpose $purpose): void
    {
        OtpCode::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    private function generate(): string
    {
        $alphabet = config('otp.alphabet');
        $max = strlen($alphabet) - 1;
        $code = '';

        for ($i = 0; $i < config('otp.length'); $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }

        return $code;
    }

    private function hash(User $user, OtpPurpose $purpose, string $destination, string $code): string
    {
        return hash_hmac('sha256', implode('|', [$user->id, $purpose->value, $destination, $code]), config('app.key'));
    }
}
