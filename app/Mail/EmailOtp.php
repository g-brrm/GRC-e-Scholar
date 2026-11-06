<?php

namespace App\Mail;

use App\Models\EmailOtp as EmailOtpModel;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailOtp extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public EmailOtpModel $emailOtp) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Email Verification Code',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: view('emails.email-otp', ['otp' => $this->emailOtp->otp])->render(),
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
