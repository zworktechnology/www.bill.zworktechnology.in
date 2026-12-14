<?php

namespace App\Mail;

use App\Enums\OtpPurpose;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent synchronously (never queued): the code must not sit in a jobs table. */
class OtpCodeMail extends Mailable
{
    public function __construct(
        public readonly string $code,
        public readonly OtpPurpose $purpose,
        public readonly int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your ".config('app.name').' verification code');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
