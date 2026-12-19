<?php

namespace App\Notifications;

use App\Models\ViolationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso de una falta media o severa (las leves no mandan correo): tipo, gravedad, cuántas lleva,
 * cuándo caduca y cómo reclamar. En el idioma de quien provocó la falta (->locale()).
 */
class StrikeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /** @param int $count Faltas activas de esa gravedad tras esta */
    public function __construct(private ViolationLog $log, private int $count) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $severity = __("strikes.severity.{$this->log->severity->value}");

        return (new MailMessage)
            ->subject(__('strikes.mail.strike_subject', ['severity' => $severity]))
            ->greeting(__('strikes.mail.greeting', ['name' => $notifiable->name]))
            ->line(__('strikes.mail.strike_line', ['type' => __("strikes.types.{$this->log->action->value}")]))
            ->line(__('strikes.mail.strike_count', [
                'severity' => $severity,
                'count'    => $this->count,
                'limit'    => $this->log->severity->limit(),
            ]))
            ->line(__('strikes.mail.strike_expires', ['date' => $this->log->expires_at->format('d/m/Y')]))
            ->line(__('strikes.mail.strike_claim', ['email' => config('mail.claims')]));
    }
}
