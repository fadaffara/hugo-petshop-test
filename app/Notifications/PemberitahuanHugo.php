<?php

namespace App\Notifications;

use App\Support\Toko;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Notifikasi in-app (lonceng) + email opsional. */
class PemberitahuanHugo extends Notification
{
    public function __construct(
        public string $judul,
        public string $pesan,
        public ?string $url = null,
        public string $tipe = 'info', // info | sukses | peringatan | bahaya
        public bool $email = false,
    ) {
    }

    public function via(object $notifiable): array
    {
        return $this->email && filled($notifiable->email ?? null) ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->judul, 'pesan' => $this->pesan, 'url' => $this->url, 'tipe' => $this->tipe];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->judul . ' · ' . Toko::nama())->line($this->pesan);

        return $this->url ? $mail->action('Lihat detail', $this->url) : $mail;
    }
}
