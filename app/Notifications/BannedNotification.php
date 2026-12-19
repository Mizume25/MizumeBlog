<?php

namespace App\Notifications;

use App\Models\BannedUser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso de baneo automático: temporal (hasta una fecha) o permanente. Dice que es automático
 * y que una persona lo revisa si se escribe al correo de reclamaciones.
 */
class BannedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    public function __construct(private BannedUser $ban) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $line = $this->ban->isPermanent()
            ? __('strikes.mail.ban_permanent')
            : __('strikes.mail.ban_temporary', ['date' => $this->ban->expires_at->format('d/m/Y')]);

        return (new MailMessage)
            ->subject(__('strikes.mail.ban_subject'))
            ->greeting(__('strikes.mail.greeting', ['name' => $notifiable->name]))
            ->line($line)
            ->line(__('strikes.mail.ban_automatic', ['email' => config('mail.claims')]));
    }
}
