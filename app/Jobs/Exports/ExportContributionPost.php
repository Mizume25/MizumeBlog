<?php

namespace App\Jobs\Exports;

use App\Models\User;
use App\Services\ContributionExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Escribe un post en la carpeta de trabajo del ZIP de contribuciones (ContributionExportService) */
class ExportContributionPost implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Segundos de espera antes de cada reintento */
    public array $backoff = [10, 60];

    /** Menor que retry_after (90) */
    public int $timeout = 80;

    public function __construct(public string $uuid, public int $userId, public int $postId) {}

    public function handle(ContributionExportService $exports): void
    {
        $user = User::find($this->userId);

        // Borrado mientras esperaba en la cola. postsOf: nunca un post de otra persona
        if ($user && $post = ContributionExportService::postsOf($user)->find($this->postId)) {
            $exports->writePost($this->uuid, $post);
        }
    }
}
