<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email con el enlace de un solo uso que confirma una reclamación (Claim::verifyEmail).
 * Va a la dirección escrita en el formulario (notificación anónima): quien reclama puede no tener cuenta.
 * Se envía en el momento, no en cola: si falla, la reclamación no se guarda y se puede reintentar.
 */
class ClaimVerificationNotification extends Notification
{
    public function __construct(private Claim $claim) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('entities.claims.mail.subject'))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $this->claim->name]))
            ->line(__('entities.claims.mail.intro'))
            ->action(__('entities.claims.mail.action'), route('claims.verify', $this->claim->verification_token))
            ->line(__('entities.claims.mail.expires', ['hours' => 24]))
            ->line(__('entities.claims.mail.ignore'));
    }
}
