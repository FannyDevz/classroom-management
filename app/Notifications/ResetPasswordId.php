<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordId extends ResetPassword
{
    private string $notifiableName = '';

    public function toMail($notifiable)
    {
        $this->notifiableName = $notifiable->name;

        return parent::toMail($notifiable);
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Atur ulang kata sandi :app', ['app' => config('app.name')]))
            ->greeting(__('Halo, :name!', ['name' => $this->notifiableName]))
            ->line(__('Kami menerima permintaan untuk mengatur ulang kata sandi akunmu. Klik tombol di bawah untuk membuat kata sandi baru.'))
            ->action(__('Buat kata sandi baru'), $url)
            ->line(__('Tautan berlaku selama :minutes menit dan hanya bisa dipakai sekali.', ['minutes' => config('auth.passwords.users.expire')]))
            ->line(__('Jika kamu tidak meminta atur ulang, abaikan email ini. Kata sandimu tidak akan berubah.'))
            ->salutation(__('Salam hangat, Tim :app', ['app' => config('app.name')]));
    }
}
