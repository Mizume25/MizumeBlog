<?php

return [
    'claims' => [
        'notes'          => 'resolution notes',
        'approved'       => 'The claim from ":name" has been accepted.',
        'rejected'       => 'The claim from ":name" has been rejected.',
        'not_reviewable' => 'This claim is no longer under review: nothing has changed.',
    ],
    'media' => [
        'delete' => 'The image ":name" has been deleted successfully.',
    ],
    'tags' => [
        'create' => 'The tag ":name" has been created successfully.',
        'edit'   => 'The tag ":old_name" has been renamed to ":new_name".',
        'delete' => 'The tag ":name" has been deleted successfully.',
    ],
    'consent' => [
        'required' => 'You must accept all the terms to continue.',
    ],
    'consent_terms' => [
        'create' => 'The term ":name" has been created successfully.',
        'edit'   => 'The term ":name" has been saved successfully.',
        'delete' => 'The term ":name" has been deleted successfully.',
    ],
    'posts' => [
        // Content saved from the editor (works/show/post). :language = saved version
        'content' => 'The :language version of ":title" has been saved.',
        'languages' => [
            'es' => 'Spanish',
            'en' => 'English',
        ],
        // Workshop form (PostController)
        'create' => 'The post ":title" has been created.',
        'edit'   => 'The post ":title" has been saved.',
        'images_removed' => '{1} 1 image that was not uploaded has been removed from the content.|[2,*] :count images that were not uploaded have been removed from the content.',
        'publish_short' => 'The content has :length characters and needs at least :min to be published. Leave it without a date (draft) or with a future date (scheduled).',
        'content_encoding' => 'The .md file must be UTF-8.',
        // Image manager (PostGalleryService)
        'gallery' => [
            'attribute' => 'image :position',
            'alt' => 'alternative text of image :position',
            'empty' => 'Image :position needs a file or an image from the media library.',
            'both' => 'Image :position: choose a file or a media library image, not both.',
            'missing' => 'The media library image no longer exists: choose another one.',
        ],
    ],
];
