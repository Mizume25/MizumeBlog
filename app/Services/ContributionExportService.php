<?php

namespace App\Services;

use App\Jobs\Exports\ExportContributionPost;
use App\Jobs\Exports\FinishContributionExport;
use App\Models\BannedUser;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Services\Drive\DriveBackupService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * ZIP con las contribuciones de un usuario: sus artículos de obra (publicados, programados, borradores y
 * ocultos; no las biografías ni la papelera), en Markdown y PDF, con sus imágenes:
 *
 *   mizumeblog-contribuciones/titulo-12/{titulo-12-es.md, titulo-12-es.pdf, …, IMG/}
 *
 * Un job por post escribe en exports/tmp-{uuid}/ (como la copia a Drive, para no pasarse del tiempo de la cola)
 * y el último lo comprime en exports/{uuid}.zip, avisa por correo y apunta users.contributions_exported_at.
 * Si algo falla no hay ZIP, y lo que dependa de él no se borra.
 */
class ContributionExportService
{
    /** Días que se conserva el ZIP y que funciona su enlace */
    public const RETENTION_DAYS = 30;

    private const DISK = 'local';
    private const DIRECTORY = 'exports';
    private const ROOT = 'mizumeblog-contribuciones';
    private const IMAGES = 'IMG';
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg'];

    public function __construct(private MarkdownService $markdown, private PostPdfService $pdf) {}

    /** Lo que entra en el ZIP. Sin posts no hay ZIP ni correo: quien lo espere no debe esperarlo */
    public static function postsOf(User $user): Builder
    {
        return DriveBackupService::postsOf($user)->whereNotNull('work_id');
    }

    public function hasPosts(User $user): bool
    {
        return self::postsOf($user)->exists();
    }

    /**
     * Pone el ZIP en cola. El correo y el idioma se guardan ahora: la cuenta puede borrarse después.
     *
     * @return bool false si no tiene posts o está pendiente el borrado de un baneo (en un baneo no hay ZIP)
     */
    public function start(User $user): bool
    {
        $ids = BannedUser::purgePending($user->email) ? collect() : self::postsOf($user)->orderBy('id')->pluck('id');

        if ($ids->isEmpty()) {
            return false;
        }

        $uuid = (string) Str::uuid();

        Bus::chain([
            ...$ids->map(fn(int $id) => new ExportContributionPost($uuid, $user->id, $id)),
            new FinishContributionExport($uuid, $user->id, $user->email, $user->name, $user->mailLocale()),
        ])->dispatch();

        return true;
    }

    /** Markdown, PDF e imágenes de un post, en cada idioma en el que tiene contenido */
    public function writePost(string $uuid, Post $post): void
    {
        $disk = Storage::disk(self::DISK);
        $folder = $this->workspace($uuid) . '/' . self::ROOT . '/' . $post->fileName('es');

        // Un reintento empieza de cero
        $disk->deleteDirectory($folder);
        $disk->makeDirectory($folder);

        $gallery = $this->galleryFiles($post);
        $copied = [];

        foreach (array_keys(array_filter($this->markdown->locales($post))) as $locale) {
            $name = "{$post->fileName($locale)}-{$locale}";

            $content = $this->markdown->rewriteImages(
                $this->markdown->source($post, $locale)['content'],
                function (string $url) use ($gallery, $folder, &$copied) {
                    $file = $this->localFile($url, $gallery);

                    return $file === null ? null : $this->copyImage($file, $folder, $copied);
                },
            );

            $disk->put("{$folder}/{$name}.md", $this->markdown->withAbsoluteUrls($content));
            $disk->put("{$folder}/{$name}.pdf", $this->pdf->make($post, $locale)->output());
        }
    }

    /** false si los posts desaparecieron mientras esperaban en la cola: no se envía un ZIP vacío */
    public function hasWritten(string $uuid): bool
    {
        return Storage::disk(self::DISK)->directories($this->workspace($uuid) . '/' . self::ROOT) !== [];
    }

    /** Comprime lo escrito. El ZIP aparece entero o no aparece: se escribe aparte y se renombra */
    public function pack(string $uuid): void
    {
        $disk = Storage::disk(self::DISK);
        $workspace = $this->workspace($uuid);
        $disk->makeDirectory($workspace . '/' . self::ROOT);

        $temporary = $this->path($uuid) . '.tmp';
        $zip = new ZipArchive();

        if ($zip->open($disk->path($temporary), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("No se pudo crear {$temporary}");
        }

        $base = $disk->path($workspace);
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($entries as $entry) {
            $name = str_replace('\\', '/', substr($entry->getPathname(), strlen($base) + 1));

            // addFile no lee el archivo hasta close(): las imágenes no pasan por memoria a la vez
            $entry->isDir() ? $zip->addEmptyDir($name) : $zip->addFile($entry->getPathname(), $name);
        }

        if (! $zip->close() || ! $disk->move($temporary, $this->path($uuid))) {
            throw new RuntimeException("No se pudo escribir {$this->path($uuid)}");
        }

        $disk->deleteDirectory($workspace);
    }

    public function path(string $uuid): string
    {
        return self::DIRECTORY . "/{$uuid}.zip";
    }

    /** Enlace firmado: no pide sesión (la cuenta puede haberse borrado) y caduca con el archivo */
    public function url(string $uuid, \DateTimeInterface $expiresAt): string
    {
        return URL::temporarySignedRoute('contributions.download', $expiresAt, ['uuid' => $uuid]);
    }

    /** Borra los ZIP caducados y lo que dejó a medias una exportación fallida */
    public function prune(): void
    {
        $disk = Storage::disk(self::DISK);
        $expired = now()->subDays(self::RETENTION_DAYS)->getTimestamp();

        foreach ($disk->files(self::DIRECTORY) as $file) {
            if ($disk->lastModified($file) < $expired) {
                $disk->delete($file);
            }
        }

        foreach ($disk->directories(self::DIRECTORY) as $directory) {
            $recent = collect($disk->allFiles($directory))
                ->contains(fn(string $file) => $disk->lastModified($file) >= now()->subDay()->getTimestamp());

            if (! $recent) {
                $disk->deleteDirectory($directory);
            }
        }
    }

    private function workspace(string $uuid): string
    {
        return self::DIRECTORY . "/tmp-{$uuid}";
    }

    /** @return array<string, string> ruta de la URL => archivo, de las imágenes de la galería y sus recortes */
    private function galleryFiles(Post $post): array
    {
        $files = [];

        foreach ($post->getMedia('gallery') as $media) {
            $files[$this->urlPath($media->getUrl())] = $media->getPath();

            if ($media->display_url !== $media->getUrl()) {
                $files[$this->urlPath($media->display_url)] = $media->getPath(Media::CROP);
            }
        }

        return $files;
    }

    private function urlPath(string $url): string
    {
        return rawurldecode((string) parse_url($url, PHP_URL_PATH));
    }

    /**
     * Archivo de una imagen de este sitio, o null (otra web, ruta relativa o fuera de su carpeta: se deja como está).
     * El contenido lo escriben los usuarios: solo imágenes, y solo de la galería, del disco público o de public/.
     *
     * @param array<string, string> $gallery Ver galleryFiles
     */
    private function localFile(string $url, array $gallery): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $path = $this->urlPath($url);

        if ($host === null ? ! str_starts_with($url, '/') : ! in_array($host, $this->ownHosts(), true)) {
            return null;
        }

        if (isset($gallery[$path])) {
            return is_file($gallery[$path]) ? $gallery[$path] : null;
        }

        if (str_contains($path, "\0")) {
            return null;
        }

        // /storage/… es el disco público (public/storage es un enlace que sale de public/)
        $public = Storage::disk('public');
        $prefix = rtrim($this->urlPath($public->url('')), '/') . '/';

        [$root, $relative] = str_starts_with($path, $prefix)
            ? [$public->path(''), substr($path, strlen($prefix))]
            : [public_path(), $path];

        $root = realpath($root);
        $file = $root === false ? false : realpath($root . '/' . ltrim($relative, '/'));

        return $file !== false
            && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
            && is_file($file)
            && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::EXTENSIONS, true)
                ? $file
                : null;
    }

    /** @return string[] */
    private function ownHosts(): array
    {
        return array_filter(array_map(
            fn(string $url) => parse_url($url, PHP_URL_HOST),
            [(string) config('app.url'), url('/'), Storage::disk('public')->url('')],
        ));
    }

    /**
     * Copia la imagen en IMG/ con un nombre limpio y sin choques.
     *
     * @param array<string, string> $copied archivo => nombre ya usado en esta carpeta
     * @return string Ruta relativa al .md
     */
    private function copyImage(string $file, string $folder, array &$copied): string
    {
        if (! isset($copied[$file])) {
            $base = Str::slug(Str::limit(pathinfo($file, PATHINFO_FILENAME), 80, '')) ?: 'imagen';
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            for ($name = "{$base}.{$extension}", $i = 2; in_array($name, $copied, true); $i++) {
                $name = "{$base}-{$i}.{$extension}";
            }

            $disk = Storage::disk(self::DISK);
            $disk->makeDirectory("{$folder}/" . self::IMAGES);

            if (! copy($file, $disk->path("{$folder}/" . self::IMAGES . "/{$name}"))) {
                throw new RuntimeException("No se pudo copiar {$file}");
            }

            $copied[$file] = $name;
        }

        return self::IMAGES . '/' . $copied[$file];
    }
}
