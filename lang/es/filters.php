<?php

return [
    'authors' => [
        'messages' => [
            'search' => 'Búsqueda',
            'year'   => 'Desde el año',
        ],
        'applied' => 'Filtros aplicados (:filters) — :total resultado|Filtros aplicados (:filters) — :total resultados',
    ],

    'users' => [
        'messages' => [
            'search' => 'Búsqueda',
        ],
        'applied' => 'Filtro Aplicado (:filters) - :total resultados'
    ],

    'works' => [
        'adult' => ['all' => 'Todo', 'safe' => 'Sin contenido explícito', 'explicit' => 'Solo contenido explícito'],
        'messages' => [
            'search'   => 'Búsqueda',
            'category' => 'Categoría',
            'medium'   => 'Formato',
            'series'   => 'Serie',
            'adult'    => 'Contenido',
            'tags'     => 'Etiquetas',
        ],
        // Valores de App\Enums\WorkCategory
        'categories' => [
            'literatura' => 'Literatura',
            'animemanga' => 'Anime y Manga',
        ],
        // Valores de App\Enums\WorkMedium
        'mediums' => [
            'libro'         => 'Libro',
            'poema'         => 'Poesía',
            'novela_ligera' => 'Novela ligera',
            'novela'        => 'Novela',
            'anime'         => 'Anime',
            'manga'         => 'Manga',
            'pelicula'      => 'Película',
            'novela_visual' => 'Novela visual',
            'novela_web'    => 'Novela web',
        ],
        'applied' => 'Filtros aplicados (:filters) — :total obra|Filtros aplicados (:filters) — :total obras',
    ],

    'posts' => [
        // Etiqueta de cada filtro (?search=, ?status=)
        'messages' => [
            'search' => 'Búsqueda',
            'status' => 'Estado',
        ],
        // Valores de App\Enums\PostFilterType
        'statuses' => [
            'all'      => 'Todos',
            'publish'  => 'Publicados',
            'pendings' => 'Pendientes',
            'drafts'   => 'Borradores',
            'trash'    => 'Papelera',
        ],
        // Resultado del filtrado: success con resultados, error sin ellos
        'applied' => [
            'success' => 'Filtros aplicados (:filters) — :total publicación|Filtros aplicados (:filters) — :total publicaciones',
            'error'   => 'No se encontraron publicaciones con (:filters)',
        ],
    ],

    'media' => [
        // Etiqueta de cada filtro (?search_name=, ?search_artist=, ?work=, ?type=)
        'messages' => [
            'search_name'   => 'Nombre de imagen',
            'search_artist' => 'Artista',
            'work'          => 'Obra',
            'type'          => 'Tipo',
        ],
        // Valores de App\Enums\MediaType
        'types' => [
            'cover'   => 'Portada',
            'profile' => 'Autor',
            'gallery' => 'Galería',
            'library' => 'Sin usar',
        ],
        // Resultado del filtrado: success con resultados, error sin ellos
        'applied' => [
            'success' => 'Filtros aplicados (:filters) — :total imagen|Filtros aplicados (:filters) — :total imágenes',
            'error'   => 'No se encontraron imágenes con (:filters)',
        ],
    ],

    'series' => [
        'messages' => ['search' => 'Nombre'],
        'applied'  => [
            'success' => 'Filtros aplicados (:filters) — :total resultado|Filtros aplicados (:filters) — :total resultados',
            'error'   => 'No se encontraron series con (:filters)',
        ],
    ],

    'tags' => [
        // Etiqueta de cada filtro (?search=)
        'messages' => [
            'search' => 'Nombre',
        ],
        // Resultado del filtrado: success con resultados, error sin ellos
        'applied' => [
            'success' => 'Filtros aplicados (:filters) — :total etiqueta|Filtros aplicados (:filters) — :total etiquetas',
            'error'   => 'No se encontraron etiquetas con (:filters)',
        ],
    ],
];
