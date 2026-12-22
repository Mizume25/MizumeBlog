<?php

return [
    'authors' => [
        'messages' => [
            'search' => 'Search',
            'year'   => 'Since the year',
        ],
        'applied' => 'Filters applied (:filters) — :total result|Filters applied (:filters) — :total results',
    ],

    'users' => [
        'messages' => [
            'search' => 'Search',
        ],
        'applied' => 'Filters applied (:filters) - :total result'
    ],

    'works' => [
        'adult' => ['all' => 'All', 'safe' => 'No explicit content', 'explicit' => 'Explicit content only'],
        'messages' => [
            'search'   => 'Search',
            'category' => 'Category',
            'medium'   => 'Format',
            'series'   => 'Series',
            'adult'    => 'Content',
            'tags'     => 'Tags',
        ],
        'categories' => [
            'literatura' => 'Literature',
            'animemanga' => 'Anime & Manga',
        ],
        'mediums' => [
            'libro'         => 'Book',
            'poema'         => 'Poetry',
            'novela_ligera' => 'Light novel',
            'novela'        => 'Novel',
            'anime'         => 'Anime',
            'manga'         => 'Manga',
            'pelicula'      => 'Movie',
            'novela_visual' => 'Visual novel',
            'novela_web'    => 'Web novel',
        ],
        'applied' => 'Filters applied (:filters) — :total work|Filters applied (:filters) — :total works',
    ],

    'posts' => [
        // Label for each filter (?search=, ?status=)
        'messages' => [
            'search' => 'Search',
            'status' => 'Status',
        ],
        // Values of App\Enums\PostFilterType
        'statuses' => [
            'all'      => 'All',
            'publish'  => 'Published',
            'pendings' => 'Pending',
            'drafts'   => 'Drafts',
            'trash'    => 'Trash',
        ],
        // Filter result: success with results, error without them
        'applied' => [
            'success' => 'Filters applied (:filters) — :total post|Filters applied (:filters) — :total posts',
            'error'   => 'No posts found with (:filters)',
        ],
    ],

    'media' => [
        // Label for each filter (?search_name=, ?search_artist=, ?work=, ?type=)
        'messages' => [
            'search_name'   => 'Image name',
            'search_artist' => 'Artist',
            'work'          => 'Work',
            'type'          => 'Type',
        ],
        // Values of App\Enums\MediaType
        'types' => [
            'cover'   => 'Cover',
            'profile' => 'Author',
            'gallery' => 'Gallery',
            'library' => 'Unused',
        ],
        // Filter result: success with results, error without them
        'applied' => [
            'success' => 'Filters applied (:filters) — :total image|Filters applied (:filters) — :total images',
            'error'   => 'No images found with (:filters)',
        ],
    ],

    'series' => [
        'messages' => ['search' => 'Name'],
        'applied'  => [
            'success' => 'Filters applied (:filters) — :total result|Filters applied (:filters) — :total results',
            'error'   => 'No series found with (:filters)',
        ],
    ],

    'tags' => [
        // Label for each filter (?search=)
        'messages' => [
            'search' => 'Name',
        ],
        // Filter result: success with results, error without them
        'applied' => [
            'success' => 'Filters applied (:filters) — :total tag|Filters applied (:filters) — :total tags',
            'error'   => 'No tags found with (:filters)',
        ],
    ],
];
