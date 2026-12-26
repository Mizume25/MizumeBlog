<?php

/**
 * Descripciones para buscadores y vistas previas al compartir (App\Support\PageMeta).
 * Unos 155 caracteres como máximo: lo que pase de ahí se corta.
 */
return [

    // Páginas sin texto propio y contenido para adultos
    'default' => 'Análisis y reseñas de anime, manga y literatura, escritos por una comunidad de lectores. En español e inglés.',

    // Textos de la card de 1200 × 630 (App\Support\ShareCard)
    'card' => [
        'site'    => 'Comunidad de lectores',
        'tagline' => 'Anime, manga y literatura',
        'author'  => 'Biografía',
        'by'      => 'Por :name',
    ],

    // Por nombre de ruta. Las obras, los posts y los autores usan sus propios datos
    'pages' => [
        'main' => [
            'title' => 'Análisis de anime, manga y literatura',
            'description' => 'Descubre análisis y reseñas de anime, manga y literatura, escritos por una comunidad de lectores, y comparte tu opinión.',
        ],
        'works.index' => [
            'title' => 'Obras',
            'description' => 'Explora el catálogo de anime, manga, novelas y libros de MizumeBlog, y lee los análisis que la comunidad ha escrito sobre cada obra.',
        ],
        'authors.index' => [
            'title' => 'Autores',
            'description' => 'Conoce a los autores de las obras de MizumeBlog: su biografía y los libros, mangas y animes que han creado.',
        ],
        'posts.index' => [
            'title' => 'Publicaciones',
            'description' => 'Los análisis y reseñas publicados en MizumeBlog sobre anime, manga y literatura.',
        ],
        'community' => [
            'title' => 'Comunidad',
            'description' => 'Qué es MizumeBlog, cómo funciona su comunidad y cómo puedes participar en ella.',
        ],
        'credits' => [
            'title' => 'Créditos',
            'description' => 'Créditos de las imágenes, los datos y los recursos que se usan en MizumeBlog.',
        ],
        'policies.index' => [
            'title' => 'Políticas',
            'description' => 'Las normas de MizumeBlog para usuarios y editores: publicaciones, comentarios y convivencia.',
        ],
        'policies.show' => [
            'title' => 'Políticas',
            'description' => 'Las normas de MizumeBlog para usuarios y editores: publicaciones, comentarios y convivencia.',
        ],
        'legality.show' => [
            'title' => 'Información legal',
            'description' => 'Información legal de MizumeBlog: aviso legal, privacidad, cookies, condiciones de uso y servicios externos.',
        ],
    ],
];
