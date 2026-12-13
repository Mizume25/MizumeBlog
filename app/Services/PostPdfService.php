<?php

namespace App\Services;

use App\Models\Post;
use App\Services\Markdown\PdfAnchorExtension;
use App\Services\Markdown\PdfImageExtension;
use App\Services\Markdown\PostLayoutExtension;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

/**
 * PDF de un post. Lo usan la descarga (WorkPostController::pdf) y la copia en Google Drive.
 */
class PostPdfService
{
    public function __construct(private MarkdownService $markdown) {}

    /**
     * El idioma se fija aquí y se restaura al terminar: en la cola no hay cookie `lang`,
     * y tanto el markdown como la vista y los campos traducibles dependen del idioma activo.
     */
    public function make(Post $post, string $locale): PdfDocument
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $files = $this->markdown->build($post);   // work o author: se deduce del post

            // loadView ya deja la vista convertida en HTML: después se puede restaurar el idioma
            return Pdf::loadView('post.pdf', [
                'content' => $this->html($post, $files),
                'post'    => $post,
                'index'   => $files['index'],
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }

    /** @param array{content: string, index: array} $files */
    private function html(Post $post, array $files): string
    {
        // El contenido lo escriben los usuarios y dompdf puede leer archivos del proyecto:
        // se quita el HTML y se bloquean los enlaces e imágenes con file:, data:, javascript:...
        $env = new Environment(['html_input' => 'strip', 'allow_unsafe_links' => false]);

        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new TableExtension());

        // El orden importa. Alineación de párrafos y tamaño de imágenes
        $env->addExtension(new PostLayoutExtension());
        // Después de la maquetación: una imagen externa pasa a enlace, y el tamaño ya se ha leído
        $env->addExtension(new PdfImageExtension($post));
        // Destino de los enlaces del índice
        $env->addExtension(new PdfAnchorExtension($files['index']));

        return (new MarkdownConverter($env))->convert($files['content'])->getContent();
    }
}
