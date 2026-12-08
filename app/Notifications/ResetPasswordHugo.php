<?php

namespace App\Notifications;

use App\Support\Toko;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Email reset kata sandi berbahasa Indonesia. */
class ResetPasswordHugo extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));
        $menit = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Reset kata sandi akun ' . Toko::nama())
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
            ->action('Buat kata sandi baru', $url)
            ->line("Tautan ini berlaku {$menit} menit.")
            ->line('Jika Anda tidak meminta reset kata sandi, abaikan email ini. Kata sandi Anda tidak akan berubah.')
            ->salutation('Salam hangat, ' . Toko::nama());
    }
}
