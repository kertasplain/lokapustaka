<?php

namespace App\Notifications;

use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StatusVerifikasiPerpustakaanNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Perpustakaan $perpustakaan,
        public readonly StatusVerifikasi $status,
        public readonly ?string $catatan = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Status Verifikasi Direktori Perpustakaan: {$this->perpustakaan->nama}")
            ->greeting('Halo, '.$notifiable->name)
            ->line("Pengajuan data perpustakaan **{$this->perpustakaan->nama}** (NPP: {$this->perpustakaan->npp}) telah diperbarui.")
            ->line("Status terbaru: **{$this->status->label()}**.");

        if (filled($this->catatan)) {
            $mail->line("Catatan verifikator: {$this->catatan}");
        }

        return $mail
            ->action('Lihat Detail Perpustakaan', route('mitra.perpustakaan.show', $this->perpustakaan))
            ->line('Terima kasih telah berpartisipasi dalam pendataan perpustakaan berbasis NPP.');
    }
}
