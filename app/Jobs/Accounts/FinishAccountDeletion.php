<?php

namespace App\Jobs\Accounts;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Borra una cuenta ya pedida cuando su ZIP está hecho. Aparte del ZIP: si falla, no se repite el correo */
class FinishAccountDeletion implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /** Menor que retry_after (90) */
    public int $timeout = 80;

    public function __construct(public int $userId) {}

    public function handle(AccountDeletionService $accounts): void
    {
        if ($user = User::find($this->userId)) {
            $accounts->finish($user);
        }
    }
}
