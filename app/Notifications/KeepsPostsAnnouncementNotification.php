<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso único a quienes ya eran editores: sus posts antiguos no tienen el término de permanencia */
class KeepsPostsAnnouncementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('entities.roles.announce.subject'))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $notifiable->name]))
            ->line(__('entities.roles.announce.intro'))
            ->line(__('entities.roles.announce.choice'))
            ->action(__('entities.roles.mail.profile'), route('profile.edit'));
    }
}
