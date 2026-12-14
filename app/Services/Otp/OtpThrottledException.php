<?php

namespace App\Services\Otp;

use RuntimeException;

class OtpThrottledException extends RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct(
            $retryAfter >= 120
                ? 'Too many codes requested. Try again in '.ceil($retryAfter / 60).' minutes.'
                : "Please wait {$retryAfter} seconds before requesting another code."
        );
    }
}
