<?php

namespace App\Services;

use App\Models\Post;
use Auth;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use Exception;
use Illuminate\Support\Facades\Storage;

class GoogleDriveService
{
    protected Client $client;
    private const DISK = 'local';
    /***
     * Cliente Drive
     */
    public function __construct()
    {
        $this->client = new Client();
        $this->client->setClientId(config('services.google.client_id'));
        $this->client->setClientSecret(config('services.google.client_secret'));
        $this->client->addScope(Drive::DRIVE_FILE); 
    }

    /** Helper */

    public function loaded (Post $post) 
    {
        $post->load('media');


        $media = $post->getMedia('gallery');

        $path = $post->user->path($post->code);

        $content = Storage::disk(self::DISK)->get($path . 'content.md');
        





        


    }


}