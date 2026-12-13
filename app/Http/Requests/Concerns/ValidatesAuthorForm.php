<?php

namespace App\Http\Requests\Concerns;

use App\Models\Author;
use Illuminate\Validation\Rule;

/**
 * Reglas comunes de StoreAuthor y UpdateAuthor. Límites = AuthorSchema (types/schemas.ts).
 */
trait ValidatesAuthorForm
{
    protected function authorRules(): array
    {
        return [
            // Al menos una identidad (authors_identity_check). El error sale en `name`, como en el schema
            'name'           => ['nullable', 'required_without_all:last_name,pseudonym', 'string', 'min:2', 'max:150'],
            'last_name'      => ['nullable', 'string', 'min:2', 'max:150'],
            'pseudonym'      => ['nullable', 'string', 'min:2', 'max:150'],
            // Negativo = a. C.
            'birth_year'     => ['nullable', 'integer', 'between:-1000,' . now()->year],
            'description'    => ['required', 'array:es,en'],
            'description.es' => ['nullable', 'required_without:description.en', 'string', 'min:50'],
            'description.en' => ['nullable', 'required_without:description.es', 'string', 'min:50'],
            'profile'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            // Puede ir vacía: una obra exige autor, así que el autor se crea antes
            'works'          => ['nullable', 'array', 'max:100'],
            'works.*'        => ['integer', 'distinct', Rule::exists('works', 'id')->withoutTrashed()],
        ];
    }

    public function attributes(): array
    {
        return $this->entityAttributes('authors', array_keys($this->authorRules()));
    }

    /** @return string[] Nombres de los autores que podrían ser el mismo */
    protected function duplicateNames(): array
    {
        return Author::possibleDuplicates($this->input('name'), $this->input('last_name'), $this->input('pseudonym'))
            ->limit(5)
            ->get()
            ->map(fn(Author $author) => $this->duplicateName($author))
            ->all();
    }
}
