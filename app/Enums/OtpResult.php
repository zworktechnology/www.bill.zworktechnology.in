<?php

namespace App\Enums;

enum OtpResult
{
    case Valid;
    case Invalid;   // wrong code, attempts left
    case Expired;   // no live code (expired, consumed, or never sent)
    case Locked;    // too many wrong guesses; code burned

    public function message(): string
    {
        return match ($this) {
            self::Valid => 'Code verified.',
            self::Invalid => 'That code is not correct. Please try again.',
            self::Expired => 'This code has expired. Request a new one.',
            self::Locked => 'Too many incorrect attempts. Request a new code.',
        };
    }
}
