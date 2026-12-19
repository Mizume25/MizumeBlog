<?php

namespace App\Notifications;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Respuesta a quien reclamó: si se ha aceptado o rechazado, con las notas del administrador.
 * En el idioma en que envió la reclamación (claims.locale), no en el del administrador.
 */
class ClaimResolvedNotification extends Notification implements ShouldQueue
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
        $result = $this->claim->status === ClaimStatus::Approved ? 'approved' : 'rejected';

        $mail = (new MailMessage)
            ->subject(__("entities.claims.mail_resolved.subject_{$result}", ['id' => $this->claim->id]))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $this->claim->name]))
            ->line(__("entities.claims.mail_resolved.{$result}", ['date' => $this->claim->created_at->format('d/m/Y')]));

        if (filled($this->claim->resolution_notes)) {
            $mail->line(__('entities.claims.mail_resolved.notes'));

            // Una línea por párrafo: MailMessage junta los saltos de línea
            foreach (preg_split('/\R+/u', trim($this->claim->resolution_notes)) as $paragraph) {
                $mail->line($paragraph);
            }
        }

        return $mail->line(__('entities.claims.mail_resolved.contact', ['email' => config('mail.claims')]));
    }
}
