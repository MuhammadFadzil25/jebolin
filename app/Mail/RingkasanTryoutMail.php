<?php

namespace App\Mail;

use App\Models\SesiUjian;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RingkasanTryoutMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly SesiUjian $sesi,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ringkasan Hasil Tryout — jebolin.com',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ringkasan-tryout');
    }
}
