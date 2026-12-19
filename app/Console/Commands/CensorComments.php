<?php

namespace App\Console\Commands;

use App\Models\Comment;
use Illuminate\Console\Command;

/**
 * Censura los comentarios ya guardados: los anteriores a CommentsController::rejectProfanity o tras ampliar la lista.
 * No se puede deshacer: el texto original no se conserva. Probar antes con --dry-run.
 */
class CensorComments extends Command
{
    protected $signature = 'comments:censor {--dry-run : Solo enseña lo que cambiaría}';

    protected $description = 'Tapa las palabras malsonantes de los comentarios ya guardados';

    public function handle(): int
    {
        $changed = 0;

        Comment::query()->chunkById(200, function ($comments) use (&$changed) {
            foreach ($comments as $comment) {
                [$clean, $count] = Comment::censor($comment->description);

                if ($count === 0) {
                    continue;
                }

                $changed++;
                $this->line("#{$comment->id} ({$count}): {$clean}");

                if (! $this->option('dry-run')) {
                    // Sin eventos ni updated_at: no es una edición del autor
                    Comment::withoutTimestamps(fn() => $comment->forceFill(['description' => $clean])->saveQuietly());
                }
            }
        });

        $this->info($this->option('dry-run') ? "{$changed} comentarios por censurar." : "{$changed} comentarios censurados.");

        return self::SUCCESS;
    }
}
