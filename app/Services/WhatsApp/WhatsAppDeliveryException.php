<?php

namespace App\Services\WhatsApp;

use App\Services\Otp\OtpDeliveryException;
use Throwable;

class WhatsAppDeliveryException extends OtpDeliveryException
{
    /**
     * @param  string|null  $detail  Safe-to-show reason from the provider (never the code or the token).
     */
    public function __construct(
        string $message = '',
        public readonly ?string $detail = null,
        public readonly ?int $httpStatus = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
