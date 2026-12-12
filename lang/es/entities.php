<?php

return [
    'reports' => [
        'sent'           => 'Reporte enviado. Un administrador lo revisará. Gracias por ayudar a cuidar la comunidad.',
        'duplicate'      => 'Ya tienes un reporte abierto sobre este post. Espera a que se revise.',
        'notes'          => 'notas de resolución',
        'resolved'       => 'Reporte cerrado como fundado.',
        'rejected'       => 'Reporte rechazado.',
        'not_reviewable' => 'Este reporte ya está cerrado: no se ha cambiado nada.',
        'fields'         => [
            'reason'  => 'motivo',
            'message' => 'mensaje',
            'media'   => 'imágenes',
        ],
    ],
    'claims' => [
        'notes'          => 'notas de resolución',
        'approved'       => 'La reclamación de «:name» se ha aceptado.',
        'rejected'       => 'La reclamación de «:name» se ha rechazado.',
        'not_reviewable' => 'Esta reclamación ya no está en revisión: no se ha cambiado nada.',
        'sent'           => 'Reclamación enviada. Un administrador la revisará.',
        'sent_verify'    => 'Reclamación enviada. Te hemos mandado un email a :email: confírmala desde el enlace (caduca en 24 horas).',
        'duplicate'      => 'Ya tienes una reclamación abierta sobre este post con este email.',
        'verified'       => 'Email confirmado: tu reclamación ya está en revisión.',
        'verify_failed'  => 'El enlace no es válido o ha caducado. Si hace falta, envía la reclamación de nuevo.',
        'fields'         => [
            'post'    => 'post',
            'name'    => 'nombre',
            'email'   => 'email',
            'message' => 'mensaje',
            'proofs'  => 'pruebas',
            'proof'   => 'enlace de prueba',
            'media'   => 'imágenes',
        ],
        'mail'           => [
            'subject'  => 'Confirma tu reclamación en MizumeBlog',
            'greeting' => 'Hola, :name',
            'intro'    => 'Hemos recibido una reclamación con esta dirección de email. Para que un administrador la revise, confírmala:',
            'action'   => 'Confirmar reclamación',
            'expires'  => 'El enlace caduca en :hours horas y solo se puede usar una vez.',
            'ignore'   => 'Si no has enviado ninguna reclamación, ignora este email.',
        ],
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
            'crop' => 'recorte de la imagen :position',
            'empty' => 'La imagen :position debe tener un archivo o una imagen de la mediateca.',
            'both' => 'Imagen :position: elige un archivo o una imagen de la mediateca, no las dos.',
            'missing' => 'La imagen de la mediateca ya no existe: elige otra.',
        ],
    ],
    'home' => [
        'saved'         => 'Se han guardado las obras de la home.',
        'automatic_on'  => 'Home automática activada: el sistema elige las obras destacadas cada día.',
        'automatic_off' => 'Home automática desactivada: vuelves a elegir las obras a mano.',
        'locked'        => 'La home está en automático. Desactívalo para elegir las obras a mano.',
    ],
    'quotes' => [
        'created' => 'Se ha añadido la cita de :author.',
        'updated' => 'Se ha guardado la cita de :author.',
        'deleted' => 'Se ha borrado la cita de :author.',
    ],
];
