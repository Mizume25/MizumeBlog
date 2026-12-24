<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Cambio de rol entre usuario y editor. Al bajar: quién lo ha hecho, qué pasa con sus publicaciones y
 * hasta cuándo, y cómo volver. El ZIP llega en otro correo (ContributionsReadyNotification).
 */
class RoleChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    public function __construct(
        public bool $promoted,
        public bool $byAdmin = false,
        public ?string $reason = null,
        public bool $keepsPosts = true,
        public ?Carbon $purgeDate = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('entities.roles.mail.' . ($this->promoted ? 'subject_up' : 'subject_down')))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $notifiable->name]));

        if ($this->promoted) {
            return $mail->line(__('entities.roles.mail.up'))
                ->action(__('entities.roles.mail.up_action'), route('panel.workshop'));
        }

        $mail->line(__('entities.roles.mail.' . ($this->byAdmin ? 'down_admin' : 'down_self')));

        if ($this->byAdmin && filled($this->reason)) {
            $mail->line(__('entities.roles.mail.reason'));

            // Una línea por párrafo: MailMessage junta los saltos de línea
            foreach (preg_split('/\R+/u', trim($this->reason)) as $paragraph) {
                $mail->line($paragraph);
            }
        }

        return $mail
            ->line(__('entities.roles.mail.' . ($this->keepsPosts ? 'kept' : 'removed'), ['date' => $this->purgeDate?->format('d/m/Y')]))
            ->line(__('entities.roles.mail.change', ['url' => route('profile.edit')]))
            ->line(__('entities.roles.mail.request_again', ['url' => route('forms.request')]))
            ->action(__('entities.roles.mail.profile'), route('profile.edit'));
    }
}
