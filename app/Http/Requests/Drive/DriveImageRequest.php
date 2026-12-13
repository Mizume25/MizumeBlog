<?php

namespace App\Http\Requests\Drive;

use Illuminate\Foundation\Http\FormRequest;

/** Imagen elegida en el selector de Google Drive: solo llega su id. */
class DriveImageRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'file_id' => ['required', 'string', 'max:200', 'regex:/^[\w-]+$/'],
        ];
    }
}
