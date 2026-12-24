<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\KeepsPostsAnnouncementNotification;
use Illuminate\Console\Command;

/**
 * Se lanza A MANO, una vez, tras desplegar (no está programado): avisa a los editores actuales de la preferencia
 * «conservar mis publicaciones». users.keeps_posts_announced_at evita repetirlo.
 */
class AnnounceKeepsPosts extends Command
{
    protected $signature = 'editors:announce-keeps-posts {--dry-run : Enseña a quién se avisaría sin enviar nada}';

    protected $description = 'Avisa una sola vez a los editores de la preferencia sobre sus publicaciones';

    public function handle(): int
    {
        $editors = User::query()->editors()
            ->whereNull('keeps_posts_announced_at')
            ->whereNull('deletion_requested_at')
            ->orderBy('id')->get();

        $dry = $this->option('dry-run');

        foreach ($editors as $editor) {
            if ($dry) {
                $this->line($editor->email);

                continue;
            }

            $editor->notify((new KeepsPostsAnnouncementNotification)->locale($editor->mailLocale()));

            // Uno a uno: si se corta, al relanzarlo no se repite a quien ya lo tiene
            User::query()->whereKey($editor->id)->toBase()->update(['keeps_posts_announced_at' => now()]);
        }

        $this->info(($dry ? 'Se avisaría a' : 'Avisados') . ": {$editors->count()}");

        return self::SUCCESS;
    }
}
