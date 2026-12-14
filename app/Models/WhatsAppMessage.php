<?php

namespace App\Models;

use App\Enums\OtpPurpose;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessage extends Model
{
    public const SENT = 'sent';

    public const FAILED = 'failed';

    protected $table = 'whatsapp_messages';

    protected $fillable = ['user_id', 'purpose', 'recipient', 'driver', 'status', 'provider_message_id', 'http_status', 'error', 'ip_address'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function purposeLabel(): string
    {
        return match (OtpPurpose::tryFrom($this->purpose)) {
            OtpPurpose::Login => 'Sign-in code',
            OtpPurpose::PasswordReset => 'Password reset',
            OtpPurpose::MobileChange => 'Number change (new)',
            OtpPurpose::MobileChangeCurrent => 'Number change (current)',
            default => $this->purpose === 'account_activation' ? 'Account activation' : ucfirst(str_replace('_', ' ', $this->purpose)),
        };
    }

    /** +91 98765 43210 style. */
    public function recipientDisplay(): string
    {
        $cc = (string) config('services.whatsapp.default_country_code', '91');
        $n = $this->recipient;

        return str_starts_with($n, $cc) && strlen($n) === strlen($cc) + 10
            ? '+'.$cc.' '.substr($n, strlen($cc), 5).' '.substr($n, -5)
            : '+'.$n;
    }

    public function maskedRecipient(): string
    {
        return Phone::mask(substr($this->recipient, -10));
    }
}
