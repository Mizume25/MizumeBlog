<?php

namespace App\Console\Commands;

use App\Services\AccountDeletionService;
use App\Services\AccountModerationService;
use App\Services\ContentPurgeService;
use Illuminate\Console\Command;

/** Tarea diaria de borrado definitivo (routes/console.php). Los posts retirados (moderation) no se borran solos */
class PurgeContent extends Command
{
    protected $signature = 'content:purge';

    protected $description = 'Borra del todo el contenido oculto cuyo plazo ha vencido';

    public function handle(ContentPurgeService $purge, AccountDeletionService $accounts, AccountModerationService $moderation): int
    {
        $accounts->retryPending();
        $moderation->purgeExpired();
        $purge->purgeFormerEditors();

        return self::SUCCESS;
    }
}
