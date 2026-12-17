<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email kode OTP 6 digit untuk layar verifikasi front-end (auth/verify-otp.blade.php).
 */
class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $code,
        public string $purpose = 'verify',
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = $this->purpose === 'reset'
            ? 'Kode Reset Kata Sandi UMBFind: '.$this->code
            : 'Kode Verifikasi UMBFind: '.$this->code;

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
            with: [
                'name' => $this->user->name,
                'code' => $this->code,
                'purpose' => $this->purpose,
            ],
        );
    }
}
