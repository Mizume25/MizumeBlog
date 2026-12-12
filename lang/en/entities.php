<?php

return [
    'reports' => [
        'sent'           => 'Report sent. An administrator will review it. Thanks for helping look after the community.',
        'duplicate'      => 'You already have an open report about this post. Wait until it is reviewed.',
        'notes'          => 'resolution notes',
        'resolved'       => 'Report closed as founded.',
        'rejected'       => 'Report rejected.',
        'not_reviewable' => 'This report is already closed: nothing has changed.',
        'fields'         => [
            'reason'  => 'reason',
            'message' => 'message',
            'media'   => 'images',
        ],
    ],
    'claims' => [
        'notes'          => 'resolution notes',
        'approved'       => 'The claim from ":name" has been accepted.',
        'rejected'       => 'The claim from ":name" has been rejected.',
        'not_reviewable' => 'This claim is no longer under review: nothing has changed.',
        'sent'           => 'Claim sent. An administrator will review it.',
        'sent_verify'    => 'Claim sent. We have emailed :email: confirm it from the link (it expires in 24 hours).',
        'duplicate'      => 'You already have an open claim about this post with this email.',
        'verified'       => 'Email confirmed: your claim is now under review.',
        'verify_failed'  => 'The link is invalid or has expired. If needed, send the claim again.',
        'fields'         => [
            'post'    => 'post',
            'name'    => 'name',
            'email'   => 'email',
            'message' => 'message',
            'proofs'  => 'evidence',
            'proof'   => 'evidence link',
            'media'   => 'images',
        ],
        'mail'           => [
            'subject'  => 'Confirm your claim on MizumeBlog',
            'greeting' => 'Hello, :name',
            'intro'    => 'We have received a claim with this email address. Confirm it so an administrator can review it:',
            'action'   => 'Confirm claim',
            'expires'  => 'The link expires in :hours hours and can only be used once.',
            'ignore'   => 'If you did not send any claim, ignore this email.',
        ],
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
            'crop' => 'crop of image :position',
            'empty' => 'Image :position needs a file or an image from the media library.',
            'both' => 'Image :position: choose a file or a media library image, not both.',
            'missing' => 'The media library image no longer exists: choose another one.',
        ],
    ],
    'home' => [
        'saved'         => 'The home works have been saved.',
        'automatic_on'  => 'Automatic home enabled: the system picks the featured works every day.',
        'automatic_off' => 'Automatic home disabled: you pick the works by hand again.',
        'locked'        => 'The home is on automatic. Turn it off to pick the works by hand.',
    ],
    'quotes' => [
        'created' => 'The quote by :author has been added.',
        'updated' => 'The quote by :author has been saved.',
        'deleted' => 'The quote by :author has been deleted.',
    ],
];
