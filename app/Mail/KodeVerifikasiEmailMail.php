<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KodeVerifikasiEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $kodeOtp,
        public readonly string $tujuan = 'verifikasi_email',
    ) {}

    public function envelope(): Envelope
    {
        $subjek = $this->tujuan === 'login_2fa'
            ? 'Kode Masuk 2FA — jebolin.com'
            : 'Kode Verifikasi Email — jebolin.com';

        return new Envelope(subject: $subjek);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.kode-verifikasi');
    }
}
