<?php

namespace App\Jobs\Exports;

use App\Jobs\Accounts\FinishAccountDeletion;
use App\Models\User;
use App\Notifications\ContributionsReadyNotification;
use App\Services\ContributionExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

/** Último paso: comprime, envía el enlace y apunta que el ZIP existe (users.contributions_exported_at) */
class FinishContributionExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /** Menor que retry_after (90) */
    public int $timeout = 80;

    public function __construct(
        public string $uuid,
        public int $userId,
        public string $email,
        public string $name,
        public string $mailLocale,
    ) {}

    public function handle(ContributionExportService $exports): void
    {
        if (! $exports->hasWritten($this->uuid)) {
            return;
        }

        $exports->pack($this->uuid);

        // A la dirección y no al usuario: puede que la cuenta ya no exista cuando salga el correo
        Notification::route('mail', $this->email)
            ->notify((new ContributionsReadyNotification($this->uuid, $this->name))->locale($this->mailLocale));

        User::query()->whereKey($this->userId)->toBase()->update(['contributions_exported_at' => now()]);

        // Si la cuenta esperaba este ZIP. En otro job: un fallo del borrado no repite el correo
        if (User::query()->whereKey($this->userId)->whereNotNull('deletion_requested_at')->exists()) {
            FinishAccountDeletion::dispatch($this->userId);
        }
    }
}
