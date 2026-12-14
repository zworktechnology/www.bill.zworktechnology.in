<?php

namespace App\Services\Otp;

use RuntimeException;

/** A code could not be delivered (WhatsApp or email). */
class OtpDeliveryException extends RuntimeException {}
