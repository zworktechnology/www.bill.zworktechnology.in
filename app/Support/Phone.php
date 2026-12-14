<?php

namespace App\Support;

final class Phone
{
    /** Indian mobile: 10 digits starting 6–9. */
    public const LOCAL_PATTERN = '/^[6-9]\d{9}$/';

    /** Digits-only international number for WhatsApp, e.g. 919876543210. */
    public static function toMsisdn(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile);

        if (strlen($digits) === 10) {
            $digits = config('services.whatsapp.default_country_code', '91').$digits;
        }

        return $digits;
    }

    /** "+91 ••••••3210" — never show the full number on unauthenticated pages. */
    public static function mask(?string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile);

        if (strlen($digits) < 4) {
            return '••••';
        }

        $cc = config('services.whatsapp.default_country_code', '91');

        return '+'.$cc.' '.str_repeat('•', max(strlen($digits) - 4, 0)).substr($digits, -4);
    }
}
