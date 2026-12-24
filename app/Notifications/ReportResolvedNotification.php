<?php

namespace App\Notifications;

use App\Enums\ReportOutcome;
use App\Models\Post;
use App\Models\Report;
use App\Models\ViolationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Resultado de un reporte fundado, para el autor del post: motivo, qué se ha hecho, el mensaje y la falta.
 * Lleva los datos sueltos y no los modelos: el post puede haberse borrado cuando salga de la cola.
 */
class ReportResolvedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /**
     * @param array<string, string> $titles Título por idioma
     * @param array{type: string, severity: string, count: int, limit: int}|null $strike Solo si es una falta nueva
     */
    public function __construct(
        public array $titles,
        public string $reason,
        public ReportOutcome $outcome,
        public ?string $authorMessage,
        public ?string $dueDate,
        public ?string $url,
        public ?array $strike,
    ) {}

    public static function for(Report $report, Post $post, ?ViolationLog $strike, int $count): self
    {
        return new self(
            $post->getTranslations('title'),
            $report->reason->value,
            $report->outcome,
            $report->author_message,
            $report->author_due_at?->format('d/m/Y'),
            $post->trashed() ? null : $post->showUrl($post->user),
            $strike ? [
                'type'     => $strike->action->value,
                'severity' => $strike->severity->value,
                'count'    => $count,
                'limit'    => $strike->severity->limit(),
            ] : null,
        );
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
            ->subject(__('entities.reports.mail.subject', ['title' => $title]))
            ->greeting(__('entities.claims.mail.greeting', ['name' => $notifiable->name]))
            ->line(__('entities.reports.mail.intro', ['title' => $title, 'reason' => __("entities.reports.reasons.{$this->reason}")]))
            ->line(__("entities.reports.mail.{$this->outcome->value}", ['date' => $this->dueDate]));

        if (filled($this->authorMessage)) {
            $mail->line(__('entities.reports.mail.message'));

            // Una línea por párrafo: MailMessage junta los saltos de línea
            foreach (preg_split('/\R+/u', trim($this->authorMessage)) as $paragraph) {
                $mail->line($paragraph);
            }
        }

        if ($this->strike) {
            $mail->line(__('strikes.mail.strike_line', ['type' => __("strikes.types.{$this->strike['type']}")]))
                ->line(__('entities.reports.mail.strike_count', [
                    'severity' => __("strikes.severity.{$this->strike['severity']}"),
                    'count'    => $this->strike['count'],
                    'limit'    => $this->strike['limit'],
                ]))
                ->line(__('strikes.mail.strike_claim', ['email' => config('mail.claims')]));
        }

        return $this->url ? $mail->action(__('entities.reports.mail.action'), $this->url) : $mail;
    }
}
