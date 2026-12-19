<?php

namespace App\Notifications;

use App\Enums\EditorRequestStatus;
use App\Models\EditorRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Respuesta a quien pidió ser editor, en el idioma en que lo envió (editor_requests.locale) */
class EditorRequestResolvedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    public function __construct(private EditorRequest $request) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $accepted = $this->request->status === EditorRequestStatus::Accepted;
        $result = $accepted ? 'accepted' : 'rejected';

        $mail = (new MailMessage)
            ->subject(__("entities.editor_requests.mail_resolved.subject_{$result}"))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $this->request->user->name]))
            ->line(__("entities.editor_requests.mail_resolved.{$result}", ['days' => EditorRequest::RETRY_DAYS]));

        if (filled($this->request->reply)) {
            $mail->line(__('entities.claims.mail_resolved.notes'));

            // Una línea por párrafo: MailMessage junta los saltos de línea
            foreach (preg_split('/\R+/u', trim($this->request->reply)) as $paragraph) {
                $mail->line($paragraph);
            }
        }

        return $accepted
            ? $mail->action(__('entities.editor_requests.mail_resolved.action'), route('panel.workshop'))
            : $mail;
    }
}
