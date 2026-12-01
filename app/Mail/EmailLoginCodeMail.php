<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailLoginCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $otpCode,
        public readonly string $magicUrl,
        public readonly int $expiresInMinutes = 15,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode & Tautan Masuk EduFlow LMS',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.login-code',
        );
    }
}
