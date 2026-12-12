<?php

namespace App\Services\Markdown;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\StringContainerHelper;

/**
 * Pone un id a cada título que está en el índice (index.json), para que los enlaces del índice del PDF
 * salten a su sección: <h3 id="seccion-1.2">.
 *
 * El índice y CommonMark no reconocen exactamente los mismos títulos (p. ej. uno dentro de una cita):
 * por eso se emparejan por texto, en orden, y no por posición.
 */
class PdfAnchorExtension implements ExtensionInterface
{
    public const PREFIX = 'seccion-';

    /** @var array<int, array{id: string, title: string}> */
    private array $entries;

    /** @param array $index Índice jerárquico de MarkdownService::build */
    public function __construct(array $index)
    {
        $this->entries = $this->flatten($index);
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, $this->apply(...));
    }

    private function apply(DocumentParsedEvent $event): void
    {
        $next = 0;

        foreach ($event->getDocument()->iterator() as $node) {
            if (! $node instanceof Heading) {
                continue;
            }

            $title = $this->plain(StringContainerHelper::getChildText($node));

            for ($i = $next; $i < count($this->entries); $i++) {
                if ($this->plain($this->entries[$i]['title']) === $title) {
                    $node->data->set('attributes/id', self::PREFIX . $this->entries[$i]['id']);
                    $next = $i + 1;
                    break;
                }
            }
        }
    }

    private function flatten(array $nodes): array
    {
        return array_merge([], ...array_map(fn(array $node) => [
            ['id' => $node['id'], 'title' => $node['title']],
            ...$this->flatten($node['children'] ?? []),
        ], $nodes));
    }

    /** Solo letras y números: el índice guarda el título con su Markdown (**negrita**) */
    private function plain(string $title): string
    {
        return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $title) ?? $title);
    }
}
