<?php

namespace App\Services\Markdown;

use App\Models\Post;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;

/**
 * Imágenes del PDF: cambia su URL por el archivo del disco.
 *
 * dompdf no descarga nada de internet (enable_remote = false) y debe seguir así: el contenido lo escriben
 * los usuarios, y el servidor acabaría pidiendo las direcciones que ellos quisieran.
 *
 * - De la galería del post (o su recorte) y de public/: se incrustan, cada una en su propio párrafo
 *   (como se ve en la web; dompdf no admite display: block en las imágenes) y sin pasar del alto de la hoja.
 * - El resto (otras webs, rutas fuera de public/): queda un enlace con su texto alternativo.
 */
class PdfImageExtension implements ExtensionInterface
{
    /** Hueco útil de una página A4 con los márgenes de pdf.css, en px */
    private const MAX_WIDTH = 715;
    private const MAX_HEIGHT = 850;

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** @var array<string, string> URL sin ?versión => archivo */
    private array $gallery = [];

    public function __construct(Post $post)
    {
        foreach ($post->getMedia('gallery') as $media) {
            $cropped = $media->display_url !== $media->getUrl();

            $this->gallery[$this->clean($media->getUrl())] = $media->getPath();
            $this->gallery[$this->clean($media->display_url)] = $cropped ? $media->getPath($media::CROP) : $media->getPath();
        }
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, $this->apply(...));
    }

    private function apply(DocumentParsedEvent $event): void
    {
        $images = [];

        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof Image) {
                $images[] = $node;
            }
        }

        foreach ($images as $image) {
            if ($file = $this->file($image->getUrl())) {
                $image->setUrl(str_replace('\\', '/', $file));
                $this->resize($image, $file);
                $this->isolate($image);
            } else {
                $this->toLink($image);
            }
        }
    }

    private function file(string $url): ?string
    {
        $url = $this->clean($url);
        $file = $this->gallery[$url] ?? null;

        if ($file !== null) {
            return is_file($file) ? $file : null;
        }

        // Ruta del propio sitio (/IMG/…): solo imágenes y solo dentro de public/
        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        $file = realpath(public_path($url));

        return $file
            && str_starts_with($file, realpath(public_path()) . DIRECTORY_SEPARATOR)
            && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::EXTENSIONS, true)
                ? $file
                : null;
    }

    /** Ancho en px: el elegido por el autor ({width=50%}) o el suyo, sin salirse de la hoja ni deformarse */
    private function resize(Image $image, string $file): void
    {
        [$width, $height] = @getimagesize($file) ?: [0, 0];

        if (! $width || ! $height) {
            return;
        }

        $chosen = preg_match('/width: (\d+)%/', $image->data->get('attributes/style', ''), $m)
            ? self::MAX_WIDTH * $m[1] / 100
            : $width;

        $fit = (int) min($chosen, self::MAX_WIDTH, self::MAX_HEIGHT * $width / $height);
        $image->data->set('attributes/style', "width: {$fit}px");
    }

    /** Deja la imagen sola en un párrafo con su alineación (centrada si no tiene) */
    private function isolate(Image $image): void
    {
        $paragraph = $image->parent();

        // Dentro de un enlace o una negrita se queda donde está
        if (! $paragraph instanceof Paragraph) {
            return;
        }

        $class = $paragraph->data->get('attributes/class', '');

        $before = $this->paragraph($class);
        while (($child = $paragraph->firstChild()) !== $image) {
            $before->appendChild($child);
        }

        if ($this->hasContent($before)) {
            $paragraph->insertBefore($before);
        }

        $own = $this->paragraph('image ' . ($class ?: 'align-center'));
        $own->appendChild($image);
        $paragraph->insertBefore($own);

        // Lo que queda detrás (puede tener más imágenes: les llegará su turno)
        if (! $this->hasContent($paragraph)) {
            $paragraph->detach();
        }
    }

    private function paragraph(string $class): Paragraph
    {
        $paragraph = new Paragraph();

        if ($class !== '') {
            $paragraph->data->set('attributes/class', $class);
        }

        return $paragraph;
    }

    private function hasContent(Paragraph $paragraph): bool
    {
        foreach ($paragraph->children() as $child) {
            if (! $child instanceof Newline && ! ($child instanceof Text && trim($child->getLiteral()) === '')) {
                return true;
            }
        }

        return false;
    }

    /** Sin la imagen, al menos su descripción y dónde verla */
    private function toLink(Image $image): void
    {
        $url = $image->getUrl();
        $children = iterator_to_array($image->children()) ?: [new Text($url)];
        $web = (bool) preg_match('#^https?://#i', $url);

        if (! $web) {
            foreach ($children as $child) {
                $image->insertBefore($child);
            }
            $image->detach();

            return;
        }

        $link = new Link($url);
        $link->replaceChildren($children);
        $image->replaceWith($link);
    }

    private function clean(string $url): string
    {
        return rawurldecode(preg_replace('/[?#].*$/', '', $url) ?? $url);
    }
}
