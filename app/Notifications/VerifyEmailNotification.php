<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email de verificación de cuenta, enviado por la cola (User::sendEmailVerificationNotification).
 * Si se agotan los intentos, el usuario puede pedir otro desde /verify-email.
 */
class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    protected function buildMailMessage($url): MailMessage
    {
        return parent::buildMailMessage($url)->greeting(__('auth.welcome'));
    }
}
