<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailId extends VerifyEmail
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
            ->subject(__('Verifikasi email akun :app', ['app' => config('app.name')]))
            ->greeting(__('Halo, :name!', ['name' => $this->notifiableName]))
            ->line(__('Terima kasih sudah mendaftar di :app. Satu langkah lagi: konfirmasi bahwa alamat email ini milikmu.', ['app' => config('app.name')]))
            ->action(__('Verifikasi email'), $url)
            ->line(__('Tautan berlaku selama :minutes menit.', ['minutes' => config('auth.verification.expire', 60)]))
            ->line(__('Jika kamu tidak merasa mendaftar, abaikan email ini — tidak ada akun yang aktif tanpa verifikasi.'))
            ->salutation(__('Salam hangat, Tim :app', ['app' => config('app.name')]));
    }
}
