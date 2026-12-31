<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KuisHarianNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{subtes: string, topik: string, pertanyaan: string}>  $cuplikanSoal
     */
    public function __construct(
        public readonly User $user,
        public readonly array $cuplikanSoal,
        public readonly string $urlDashboard,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kuis Harian jebolin.com — Pemanasan 3 Menit Hari Ini',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kuis-harian',
        );
    }
}
