<?php

namespace App\Services\Markdown;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;

/**
 * Maquetación propia de los posts en la exportación a PDF. Mismo criterio que
 * resources/js/lib/remark-post-layout.ts (web y editor visual):
 *
 * - Párrafo: `Texto {align=center}` al final (left, center, right; justify es lo normal).
 * - Imagen: `![alt](media:clave){width=50%}` justo detrás (10–100 %).
 *
 * Solo se aceptan esos valores: nunca llega al HTML un atributo escrito por el usuario.
 */
class PostLayoutExtension implements ExtensionInterface
{
    private const ALIGN = '/[ \t]*\{align=(left|center|right|justify)\}[ \t]*$/';
    private const WIDTH = '/^\{width=(\d{1,3})%\}/';

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, $this->apply(...));
    }

    private function apply(DocumentParsedEvent $event): void
    {
        $paragraphs = [];
        $images = [];

        // Primero se recogen: modificar el árbol mientras se recorre lo rompería
        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof Paragraph) {
                $paragraphs[] = $node;
            } elseif ($node instanceof Image) {
                $images[] = $node;
            }
        }

        array_walk($images, $this->width(...));
        array_walk($paragraphs, $this->align(...));
    }

    private function width(Image $image): void
    {
        $text = $image->next();

        if (! $text instanceof Text || ! preg_match(self::WIDTH, $text->getLiteral(), $m)) {
            return;
        }

        $text->setLiteral(substr($text->getLiteral(), strlen($m[0])));

        $width = min(max((int) $m[1], 10), 100);
        $image->data->set('attributes/style', "width: {$width}%");
    }

    private function align(Paragraph $paragraph): void
    {
        $text = $paragraph->lastChild();

        if (! $text instanceof Text || ! preg_match(self::ALIGN, $text->getLiteral(), $m)) {
            return;
        }

        $text->setLiteral(substr($text->getLiteral(), 0, -strlen($m[0])));

        // La marca en su propia línea: tampoco queda el salto
        if ($text->getLiteral() === '') {
            $previous = $text->previous();
            $text->detach();

            if ($previous instanceof Newline) {
                $previous->detach();
            }
        }

        $paragraph->data->set('attributes/class', "align-{$m[1]}");
    }
}
