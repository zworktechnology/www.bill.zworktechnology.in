<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case Login = 'login';
    case PasswordReset = 'password_reset';
    case MobileChange = 'mobile_change';                 // code to the NEW WhatsApp number
    case MobileChangeCurrent = 'mobile_change_current';  // code to the CURRENT WhatsApp number
    case EmailChange = 'email_change';                   // code to the NEW email address
    case EmailChangeCurrent = 'email_change_current';    // code to the CURRENT email address

    public function viaEmail(): bool
    {
        return $this === self::EmailChange || $this === self::EmailChangeCurrent;
    }

    /** Short line shown in the email / used in logs. */
    public function reason(): string
    {
        return match ($this) {
            self::Login => 'sign in',
            self::PasswordReset => 'reset your password',
            self::MobileChange, self::MobileChangeCurrent => 'change your WhatsApp number',
            self::EmailChange, self::EmailChangeCurrent => 'change your email address',
        };
    }
}
