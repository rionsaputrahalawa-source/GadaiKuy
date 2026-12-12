<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetAccountPassword extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Pemulihan kata sandi GadaiKuy')
            ->greeting('Halo, '.$notifiable->name.'.')
            ->line('Kami menerima permintaan untuk memulihkan akses akun GadaiKuy Anda.')
            ->action('Atur ulang kata sandi', rtrim(config('app.url'), '/').route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false))
            ->line("Tautan ini berlaku selama {$minutes} menit dan hanya dapat digunakan sekali.")
            ->line('Jika Anda tidak meminta pemulihan akun, abaikan email ini.')
            ->salutation('Tim GadaiKuy');
    }
}
