<?php

namespace App\Notifications;

use App\Models\BannedUser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso de baneo, temporal (hasta una fecha) o permanente. El automático dice que lo es; el de un administrador
 * (banned_by) lleva su motivo. Los permanentes avisan de cuándo se borra el contenido.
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
        $manual = $this->ban->banned_by !== null;
        $key = 'strikes.mail.ban_' . ($manual ? 'manual_' : '') . ($this->ban->isPermanent() ? 'permanent' : 'temporary');

        $mail = (new MailMessage)
            ->subject(__('strikes.mail.ban_subject'))
            ->greeting(__('strikes.mail.greeting', ['name' => $notifiable->name]))
            ->line(__($key, ['date' => $this->ban->expires_at?->format('d/m/Y')]));

        if ($manual) {
            $mail->line(__('strikes.mail.ban_reason'));

            // Una línea por párrafo: MailMessage junta los saltos de línea
            foreach (preg_split('/\R+/u', trim($this->ban->reason)) as $paragraph) {
                $mail->line($paragraph);
            }
        }

        if ($this->ban->isPermanent() && $this->ban->purge_at) {
            $mail->line(__('strikes.mail.ban_purge', ['date' => $this->ban->purge_at->format('d/m/Y')]));
        }

        return $mail->line(__('strikes.mail.' . ($manual ? 'ban_contact' : 'ban_automatic'), ['email' => config('mail.claims')]));
    }
}
