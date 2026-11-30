<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AccountStatusNotification extends Notification
{
    public function __construct(
        public string $status,
        public ?string $reason = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $approved = $this->status === 'approved';

        return [
            'status' => $this->status,

            'title' => $approved
                ? 'Your Account is Approved!'
                : 'Your Account Was Rejected',

            'message' => $approved
                ? 'Selamat! Akun kamu telah diverifikasi oleh tim SIKLUSKITA. Sekarang kamu dapat menikmati layanan yang tersedia.'
                : 'Mohon maaf, pengajuan akun kamu belum dapat kami setujui.',

            'reason' => $this->reason,
        ];
    }
}
