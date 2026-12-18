<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly string $purpose,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode verifikasi PANEMU');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.otp-code',
            with: [
                'code' => $this->code,
                'purpose' => $this->purpose,
                'purposeLabel' => match ($this->purpose) {
                    'registration' => 'pendaftaran',
                    'profile_contact' => 'perubahan kontak',
                    'seller_contact' => 'perubahan kontak toko',
                    default => 'login',
                },
            ],
        );
    }
}
