<?php

return [
    'claims' => [
        'notes'          => 'notas de resolución',
        'approved'       => 'La reclamación de «:name» se ha aceptado.',
        'rejected'       => 'La reclamación de «:name» se ha rechazado.',
        'not_reviewable' => 'Esta reclamación ya no está en revisión: no se ha cambiado nada.',
    ],
    'media' => [
        'delete' => 'La imagen «:name» se ha borrado correctamente.',
    ],
    'tags' => [
        'create' => 'La etiqueta «:name» se ha creado correctamente.',
        'edit'   => 'La etiqueta «:old_name» ahora se llama «:new_name».',
        'delete' => 'La etiqueta «:name» se ha borrado correctamente.',
    ],
    'consent' => [
        'required' => 'Debes aceptar todas las condiciones para continuar.',
    ],
    'consent_terms' => [
        'create' => 'El término «:name» se ha creado correctamente.',
        'edit'   => 'El término «:name» se ha guardado correctamente.',
        'delete' => 'El término «:name» se ha borrado correctamente.',
    ],
    'posts' => [
        // Guardado del contenido desde el editor (works/show/post). :language = versión guardada
        'content' => 'Se ha guardado la versión en :language de «:title».',
        'languages' => [
            'es' => 'castellano',
            'en' => 'inglés',
        ],
        // Formulario del taller (PostController)
        'create' => 'La publicación «:title» se ha creado correctamente.',
        'edit'   => 'La publicación «:title» se ha guardado correctamente.',
        'images_removed' => '{1} Se ha quitado del contenido 1 imagen que no se ha subido.|[2,*] Se han quitado del contenido :count imágenes que no se han subido.',
        'publish_short' => 'El contenido tiene :length caracteres y necesita al menos :min para publicarse. Déjalo sin fecha (borrador) o con una fecha futura (programado).',
        'content_encoding' => 'El archivo .md debe estar en UTF-8.',
        // Gestor de imágenes (PostGalleryService)
        'gallery' => [
            'attribute' => 'imagen :position',
            'alt' => 'texto alternativo de la imagen :position',
            'empty' => 'La imagen :position debe tener un archivo o una imagen de la mediateca.',
            'both' => 'Imagen :position: elige un archivo o una imagen de la mediateca, no las dos.',
            'missing' => 'La imagen de la mediateca ya no existe: elige otra.',
        ],
    ],
];
