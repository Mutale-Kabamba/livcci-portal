<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyMemberEmail extends VerifyEmail
{
    public function __construct(public bool $isReminder = false)
    {
    }

    public function toMail($notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->from((string) config('mail.from.address', 'livcci2019@gmail.com'), 'LivCCI Secretariat')
            ->subject($this->isReminder
                ? 'Reminder: Verify your email address — LivCCI'
                : 'Verify your email address — LivCCI')
            ->view('emails.verify-email', [
                'user' => $notifiable,
                'verificationUrl' => $verificationUrl,
                'isReminder' => $this->isReminder,
            ]);
    }
}
