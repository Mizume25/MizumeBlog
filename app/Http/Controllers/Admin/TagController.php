<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\TagFilterRequest;
use App\Models\Tag;
use Inertia\Inertia;
use App\Filters\TagFilter;
use App\Http\Requests\Store\StoreTag;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    /**
     * Vista de General
     * Index + create / edit 
     */
    public function manage(TagFilterRequest $request)
    {
        
        $filters = $request->validated();

        $filter = new TagFilter($filters);

        $paginated = $filter
            ->apply(Tag::latest('id'))
            ->paginate(6)
            ->withQueryString();

        // now() en vez de flash() para que el mensaje no sobreviva a la siguiente petición
        if (filled($filters['search'] ?? null)) {
            [$type, $text] = $this->message($filters['search'], $paginated->total());
            session()->now($type, $text);
        }

        $raws = $paginated->map(fn($tag) => [
            'id' => $tag->id,
            'name'   => $tag->getTranslations('name'),
        ]);

        return Inertia::render('panel/workshop/entities/tag/manage', [
            'paginated' => $paginated,
            'raws' => $raws,
            'filter' => (object) $filters,
        ]);

    }

    /**
     * Crear un Tag
     */
    public function store (StoreTag $request) {


     return DB::transaction(function () use ($request) {

            Tag::create($request->validated());



            
     },3);


     return back()->with('success', '');

    }





    /**
     * Mensaje de la búsqueda por nombre (único filtro): success si hay resultados, error si no.
     *
     * @return array{0: 'success'|'error', 1: string}
     */
    private function message(string $search, int $total): array
    {
        $filters = __('filters.tags.messages.search') . ": {$search}";

        return $total > 0
            ? ['success', trans_choice('filters.tags.applied.success', $total, ['filters' => $filters, 'total' => $total])]
            : ['error',   __('filters.tags.applied.error', ['filters' => $filters])];
    }


//use Illuminate\Support\Facades\DB;

//public function store(Request $request)
//{
//    return DB::transaction(function () use ($request) {
//        // Operaciones de base de datos atómicas
//        $order = Order::create($request->validated());
//        
//       $order->items()->createMany($request->items);
//        
        // Si algo falla aquí, todo se revierte automáticamente
//        return $order;
//    }, 3); // Opcional: 3 intentos en caso de deadlock
//}  
}
