<?php

namespace App\Notifications;

use App\Enums\ClaimTarget;
use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso a la administración (config mail.claims) de que hay una reclamación por revisar.
 * Sale cuando entra en revisión: con el email ya verificado, nunca antes.
 * No incluye el mensaje ni los datos de quien reclama: se ven en el backoffice.
 */
class ClaimReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    public function __construct(private Claim $claim) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $target = match ($this->claim->target) {
            ClaimTarget::Work => $this->claim->work?->title,
            ClaimTarget::Url  => $this->claim->target_url,
            default           => $this->claim->posts()->withTrashed()->first()?->title,
        };

        return (new MailMessage)
            ->subject(__('entities.claims.mail_received.subject', ['id' => $this->claim->id]))
            ->greeting(__('entities.claims.mail_received.greeting'))
            ->line(__('entities.claims.mail_received.intro', ['target' => $target ?? '—']))
            ->action(__('entities.claims.mail_received.action'), route('panel.backoffice.claims.show', $this->claim));
    }
}
