<?php

return [
    'connect' => [
        'connected'     => 'Google Drive connected.',
        'disconnected'  => 'Google Drive disconnected. The backup already in your Drive is kept.',
        'cancelled'     => 'Google Drive was not connected.',
        'invalid_state' => 'The connection has expired. Please try again.',
        'failed'        => 'Google did not complete the connection. Please try again.',
        'not_granted'   => 'The Google Drive permission is missing: tick it on Google\'s screen to continue.',
    ],
    'backup' => [
        'started'  => 'Backup in progress. You can close this page.',
        'running'  => 'A backup is already in progress.',
        'cooldown' => 'Wait :minutes minutes between one backup and the next.',
        'no_posts' => 'You have no posts to save yet.',
    ],
    'picker' => [
        'unavailable' => 'Google Drive is not available right now.',
    ],
    'image' => [
        'invalid' => 'Choose a JPG, PNG or WebP image of up to 5 MB.',
        'failed'  => 'The image could not be fetched from Google Drive. Please try again.',
    ],
    'errors' => [
        'auth' => 'Connect Google Drive from your settings: the permission is missing or has expired.',
    ],
];
