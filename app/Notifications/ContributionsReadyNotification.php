<?php

namespace App\Notifications;

use App\Services\ContributionExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Enlace al ZIP de contribuciones. Va a una dirección (Notification::route), no a un usuario */
class ContributionsReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /** Fijada al crear el ZIP: un reintento del correo no la alarga */
    public Carbon $expiresAt;

    public function __construct(public string $uuid, public string $name)
    {
        $this->expiresAt = now()->addDays(ContributionExportService::RETENTION_DAYS);
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('entities.contributions.mail.subject'))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $this->name]))
            ->line(__('entities.contributions.mail.intro'))
            ->action(__('entities.contributions.mail.action'), app(ContributionExportService::class)->url($this->uuid, $this->expiresAt))
            ->line(__('entities.contributions.mail.expires', ['date' => $this->expiresAt->format('d/m/Y')]));
    }
}
