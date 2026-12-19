<?php

namespace App\Notifications;

use App\Models\EditorRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso a la administración (config mail.claims): alguien pide ser editor. El mensaje se lee en el backoffice. */
class EditorRequestReceivedNotification extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject(__('entities.editor_requests.mail_received.subject', ['id' => $this->request->id]))
            ->greeting(__('entities.editor_requests.mail_received.greeting'))
            ->line(__('entities.editor_requests.mail_received.intro'))
            ->action(__('entities.editor_requests.mail_received.action'), route('panel.backoffice.requests'));
    }
}
