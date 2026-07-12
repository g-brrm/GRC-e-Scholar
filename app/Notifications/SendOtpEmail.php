<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendOtpEmail extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $otp,
        public readonly int $expiresInMinutes = 10,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your GRC e-Scholar Verification Code')
            ->greeting('Hello!')
            ->line('You are almost done setting up your GRC e-Scholar account.')
            ->line('Use the verification code below to complete your onboarding:')
            ->line("**{$this->otp}**")
            ->line("This code expires in {$this->expiresInMinutes} minutes.")
            ->line('If you did not request this code, please ignore this email.')
            ->salutation('GRC e-Scholar Team');
    }
}
