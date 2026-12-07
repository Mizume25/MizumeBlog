<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Tag;
use App\Models\Work;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WorkController extends Controller
{
    use SharesConsentTerms;

    /**
     * Vsita de Formulario para crear un Work
     */
    public function create()
    {

        $v = $this->values();

        return Inertia::render('panel/workshop/entities/work/create', [
            'tags' => $v['tags'],
            'authors' => $v['authors'],
            ...$this->communityTermsProps(),
        ]);
    }


    /**
     * Crear un Work
     */
    public function store() {}

    /**
     * Vista de Formulario para editar un Work
     */
    public function edit(Work $work)
    {

        $work->load('media', 'authors', 'tags');

        $v = $this->values();


        return Inertia::render('panel/workshop/entities/work/edit', [
            'tags' => $v['tags'],
            'authors' => $v['authors'],
            'work' => [
                ...$work->toArray(),
                'title'   => $work->getTranslations('title'),
                'sinopsi' => $work->getTranslations('sinopsi'),
            ],
            'displayTitle' => $work->title,
            'publish_date' => $work->publish_date?->format('Y-m-d'),
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Valores que necesita los formularios
     */
    private function values()
    {
        $tags = Tag::all();


        $authors = Author::query()
            ->get(['id', 'name', 'last_name', 'pseudonym'])
            ->map(fn(Author $author) => [
                'id'   => $author->id,
                'name' => $author->display_name,
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();


        return [
            'tags' => $tags,
            'authors' => $authors
        ];
    }
}
