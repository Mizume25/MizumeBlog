<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ha vencido el plazo para corregir un post reportado: falta leve */
class ReportIgnoredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /** @param array<string, string> $titles Título por idioma */
    public function __construct(public array $titles, public ?string $url) {}

    public static function for(Post $post): self
    {
        return new self($post->getTranslations('title'), $post->showUrl($post->user));
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->titles[app()->getLocale()] ?? reset($this->titles);

        $mail = (new MailMessage)
            ->subject(__('entities.reports.mail.ignored_subject', ['title' => $title]))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $notifiable->name]))
            ->line(__('entities.reports.mail.ignored', ['title' => $title]))
            ->line(__('strikes.mail.strike_claim', ['email' => config('mail.claims')]));

        return $this->url ? $mail->action(__('entities.reports.mail.action'), $this->url) : $mail;
    }
}
