<?php

namespace App\Mail;

use App\Models\FormasiSeleksi;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotifikasiPeringkatTurunMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly FormasiSeleksi $formasi,
        public readonly float $skorAnda,
        public readonly float $skorPesaing,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Peringkat Formasi Anda Tersalip — jebolin.com',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.peringkat-turun');
    }
}
