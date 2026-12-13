<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetSandiNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expireMinutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 30);

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi - Tani Harvest')
            ->view('emails.reset-sandi', [
                'user'          => $notifiable,
                'resetUrl'      => $resetUrl,
                'expireMinutes' => $expireMinutes,
            ]);
    }
}
