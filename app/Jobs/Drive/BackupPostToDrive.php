<?php

namespace App\Jobs\Drive;

use App\Models\DriveConnection;
use App\Models\Post;
use App\Services\Drive\DriveBackupService;
use App\Services\Drive\DriveClient;
use App\Services\MarkdownService;
use App\Services\PostPdfService;
use Illuminate\Bus\Batchable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Sube un post en PDF y en Markdown, en cada idioma en el que tiene contenido. */
class BackupPostToDrive extends DriveJob
{
    use Batchable;

    /** @param array{pdf: string, md: string} $folders Ids de las carpetas de destino */
    public function __construct(public int $connectionId, public int $postId, public array $folders) {}

    public function handle(DriveClient $drive, MarkdownService $markdown, PostPdfService $pdf): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $this->attempt($this->connectionId, function (DriveConnection $connection) use ($drive, $markdown, $pdf) {
            // Borrado mientras esperaba en la cola. postsOf: nunca un post de otra persona
            if (! $post = DriveBackupService::postsOf($connection->user)->find($this->postId)) {
                return;
            }

            // Solo los idiomas que existen: source() y make() recurren al otro si falta el pedido
            foreach (array_keys(array_filter($markdown->locales($post))) as $locale) {
                $name = $this->fileName($post, $locale);

                $this->once("{$locale}.md", fn() => $drive->upload(
                    $connection, $this->folders['md'], "{$name}.md", $this->withAbsoluteUrls($markdown->source($post, $locale)['content']), 'text/markdown',
                ));
                $this->once("{$locale}.pdf", fn() => $drive->upload(
                    $connection, $this->folders['pdf'], "{$name}.pdf", $pdf->make($post, $locale)->output(), 'application/pdf',
                ));
            }
        });
    }

    /** Fuera de la web, una ruta como /storage/… no abre nada */
    private function withAbsoluteUrls(string $content): string
    {
        return preg_replace('#\]\(/(?!/)#', '](' . url('/') . '/', $content) ?? $content;
    }

    /** El id evita que dos posts con el mismo título se confundan: Drive admite nombres repetidos */
    private function fileName(Post $post, string $locale): string
    {
        $title = Str::slug(Str::limit($post->getTranslation('title', $locale), 100, '')) ?: 'post';

        return "{$title}-{$post->id}-{$locale}";
    }

    /** Al reintentar, no vuelve a subir lo que ya está: quedaría duplicado */
    private function once(string $file, callable $upload): void
    {
        $key = "drive-backup:{$this->folders['md']}:{$this->postId}:{$file}";

        if (! Cache::has($key)) {
            $upload();
            Cache::put($key, true, now()->addHours(2));
        }
    }
}
