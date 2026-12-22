<?php

namespace App\Services;

use App\Casts\StringList;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Imports\WorksImport;
use App\Models\Author;
use App\Models\Tag;
use App\Models\Work;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * Alta de varias obras desde un CSV, en dos pasos:
 *
 * 1. preview(): lee y valida el archivo sin escribir nada. Devuelve, fila a fila, qué se creará y qué se reutiliza
 *    (autores y etiquetas que ya existen, obras parecidas). Si todo es válido, guarda lo leído en la caché con un token.
 * 2. import(): crea exactamente lo que se confirmó (lo de la caché, no un archivo nuevo). Cada obra deja su ticket,
 *    como las importaciones de Hardcover (RevisionService::import), y todos comparten `batch`: en el backoffice
 *    la importación es un solo ticket que se acepta entero y verifica lo creado con ella.
 *
 * Un CSV no lleva imágenes: portadas y fotos se suben después (panel.works.images).
 * Todo o nada: con una sola fila mal, no se crea ninguna; se corrige el archivo y se vuelve a subir.
 */
class CsvWorkImportService
{
    /** Filas por archivo: cada una es un ticket que alguien tiene que revisar */
    public const int MAX_ROWS = 50;

    /**
     * Sinopsis importada: solo los primeros 255 caracteres, venga lo que venga en la celda. Se recorta al leer,
     * así la vista previa ya enseña lo que se guardará. La completa se escribe después en la ficha.
     */
    public const int SINOPSI_MAX = 255;

    /** Lo confirmado se guarda 30 minutos */
    private const int TOKEN_TTL = 1800;

    /** Separador de las listas dentro de una celda: «Frank Herbert | Brian Herbert» */
    public const string LIST_SEPARATOR = '|';

    /**
     * Etiquetas: por comas («Misterio, Sobrenatural») o por «|». La celda llega entera aunque el CSV separe
     * columnas por comas: al contener comas va entre comillas, y Excel o Google Sheets las ponen solos.
     * Los autores siguen solo con «|»: un nombre puede llevar coma («Herbert, Frank»).
     */
    private const string TAG_SEPARATORS = '/[,|]/';

    /**
     * Plantilla que se descarga (public/Plantilla.csv): Title, Category, Medium, Publish Date, Author, Tags, Synopsis.
     * Laravel Excel pasa las cabeceras a slug («Publish Date» → «publish_date»).
     */
    public const string TEMPLATE = 'Plantilla.csv';

    /**
     * Columnas que se leen: solo las imprescindibles, las de la plantilla. Lo opcional del formulario
     * (abreviatura, títulos alternativos, el otro idioma, imágenes) se completa después en cada ficha.
     * Obligatorias: título, categoría, medio, autores y etiquetas.
     */
    public const array COLUMNS = ['title', 'category', 'medium', 'publish_date', 'authors', 'tags', 'sinopsi'];

    private const array REQUIRED = ['title', 'category', 'medium', 'authors', 'tags'];

    /** Otros nombres de cabecera que también valen (ya en slug, como las deja Laravel Excel) */
    private const array ALIASES = [
        'author'               => 'authors',
        'tag'                  => 'tags',
        'synopsis'             => 'sinopsi',
        'titulo'               => 'title',
        'categoria'            => 'category',
        'medio'                => 'medium',
        'fecha'                => 'publish_date',
        'fecha_publicacion'    => 'publish_date',
        'fecha_de_publicacion' => 'publish_date',
        'autor'                => 'authors',
        'autores'              => 'authors',
        'etiqueta'             => 'tags',
        'etiquetas'            => 'tags',
        'sinopsis'             => 'sinopsi',
    ];

    /**
     * Otros nombres de medio que también valen (en slug): la web llama «Poesía» a lo que por dentro es `poema`,
     * y la novela web se escribe a veces a la inglesa («novel_web», «Web novel»)
     */
    private const array MEDIUM_ALIASES = [
        'poesia'    => WorkMedium::Poema->value,
        'novel-web' => WorkMedium::NovelaWeb->value,
        'web-novel' => WorkMedium::NovelaWeb->value,
    ];

    public function __construct(private RevisionService $revisions) {}

    // --- Paso 1: leer y enseñar ---

    /**
     * @return array{token: string|null, valid: bool, total: int, rows: array, new_authors: string[], new_tags: string[], has_duplicates: bool, error: string|null}
     */
    public function preview(UploadedFile $file, int $userId): array
    {
        try {
            $sheet = Excel::toCollection(
                new WorksImport(WorksImport::delimiterOf($file->getRealPath()), self::MAX_ROWS),
                $file,
                null,
                \Maatwebsite\Excel\Excel::CSV,
            )->first() ?? collect();
        } catch (Throwable $e) {
            report($e);

            return $this->failed(__('entities.csv.unreadable'));
        }

        if ($sheet->isEmpty()) {
            return $this->failed(__('entities.csv.empty'));
        }

        if ($sheet->count() > self::MAX_ROWS) {
            return $this->failed(__('entities.csv.too_many', ['max' => self::MAX_ROWS]));
        }

        $missing = array_diff(self::REQUIRED, array_keys($this->columnsOf($sheet->first())));

        if ($missing !== []) {
            return $this->failed(__('entities.csv.missing_columns', ['columns' => implode(', ', $missing)]));
        }

        // Fila 1 = cabeceras: la primera obra es la fila 2 del archivo
        $rows = $sheet->values()->map(fn(Collection $raw, int $i) => $this->normalize($raw, $i + 2));

        $seen = [];
        $preview = $rows->map(function (array $row) use (&$seen) {
            $errors = $this->errorsOf($row);

            // Dos filas con la misma obra: solo la primera (el mismo título en es y en cuenta una vez).
            // El anime y el manga de una historia son dos obras (WorkMedium::comparable)
            if ($row['title'] !== null) {
                $medium = WorkMedium::tryFrom((string) ($row['medium'] ?? ''));
                $key = StringList::key($row['title']) . '|' . ($medium?->comparable()[0]->value ?? '');

                if (isset($seen[$key])) {
                    $errors[] = __('entities.csv.repeated', ['row' => $seen[$key]]);
                }

                $seen[$key] ??= $row['row'];
            }

            return $this->describe($row, array_values(array_unique($errors)));
        });

        $valid = $preview->every(fn(array $row) => $row['errors'] === []);
        $token = null;

        if ($valid) {
            $token = (string) Str::uuid();
            Cache::put($this->cacheKey($userId, $token), $rows->all(), self::TOKEN_TTL);
        }

        return [
            'token'          => $token,
            'valid'          => $valid,
            'total'          => $preview->count(),
            'rows'           => $preview->all(),
            'new_authors'    => $preview->flatMap(fn($row) => collect($row['authors'])->whereNull('existing')->pluck('name'))->unique(fn($n) => StringList::key($n))->values()->all(),
            'new_tags'       => $preview->flatMap(fn($row) => collect($row['tags'])->whereNull('existing')->pluck('name'))->unique(fn($n) => StringList::key($n))->values()->all(),
            'has_duplicates' => $preview->contains(fn($row) => $row['duplicates'] !== []),
            'error'          => null,
        ];
    }

    /** Lo guardado en el paso 1, o null si caducó o no es de este usuario */
    public function confirmed(int $userId, string $token): ?array
    {
        return Cache::get($this->cacheKey($userId, $token));
    }

    /** @return string[] Obras parecidas que ya existen, de todas las filas */
    public function duplicateNames(array $rows): array
    {
        return collect($rows)->flatMap(fn(array $row) => $this->duplicatesOf($row))->unique()->values()->all();
    }

    // --- Paso 2: crear ---

    /**
     * Crea todas las obras en una transacción: si una falla, no queda ninguna.
     *
     * @return array{works: int[], authors: int[]} Ids de lo creado, para subir después sus imágenes
     */
    public function import(array $rows, int $userId, string $token): array
    {
        $created = ['works' => [], 'authors' => []];

        // Un solo ticket en el backoffice para toda la importación. Closure normal (no fn): $created va por referencia
        $this->revisions->inBatch((string) Str::uuid(), function () use ($rows, &$created) {
            DB::transaction(function () use ($rows, &$created) {
                foreach ($rows as $row) {
                    $new = [];

                    $work = $this->revisions->import(function (Work $work) use ($row, &$new) {
                        $authors = array_map(fn(string $name) => $this->existingAuthor($name) ?? $this->createAuthor($name), $row['authors']);
                        $tags = array_map(fn(string $name) => Tag::findOrCreateNormalized($name), $row['tags']);

                        // En el idioma de la vista previa. Sin sinopsis: vacía, no NULL (como el formulario)
                        $work->replaceTranslations('title', [$row['locale'] => $row['title']]);
                        $work->replaceTranslations('sinopsi', $row['sinopsi'] !== null ? [$row['locale'] => $row['sinopsi']] : []);

                        $work->fill([
                            'category'     => $row['category'],
                            'medium'       => $row['medium'],
                            'publish_date' => $row['publish_date'],
                        ])->save();

                        $work->authors()->sync(array_unique(array_map(fn(Author $a) => $a->id, $authors)));
                        $work->tags()->sync(array_unique(array_map(fn(Tag $t) => $t->id, $tags)));

                        // Solo lo creado ahora: lo reutilizado conserva su estado y sus tickets
                        return $new = array_values(array_filter([...$authors, ...$tags], fn($entity) => $entity->wasRecentlyCreated));
                    });

                    $created['works'][] = $work->id;
                    foreach ($new as $entity) {
                        if ($entity instanceof Author) {
                            $created['authors'][] = $entity->id;
                        }
                    }
                }
            });
        });

        // Un token, un alta: volver a enviarlo no duplica nada
        Cache::forget($this->cacheKey($userId, $token));

        return $created;
    }

    // --- Filas ---

    /** Celdas → valores de la obra. Las vacías, null; las listas, sin repetidos */
    private function normalize(Collection $raw, int $line): array
    {
        $cells = $this->columnsOf($raw);
        $text = fn(string $column) => filled($value = Str::squish((string) ($cells[$column] ?? ''))) ? $value : null;
        // La sinopsis conserva sus saltos de línea
        $long = fn(string $column) => filled($value = trim(str_replace("\r\n", "\n", (string) ($cells[$column] ?? '')))) ? $value : null;
        $list = fn(string $column, string $separators) => StringList::clean(preg_split($separators, (string) ($cells[$column] ?? '')));

        return [
            'row'          => $line,
            // Los textos van en el idioma con el que se usa la web ahora: es → español; si no, inglés
            'locale'       => self::locale(),
            'title'        => $text('title'),
            'category'     => $this->enumValue(WorkCategory::class, $text('category')),
            'medium'       => $this->mediumValue($text('medium')),
            'publish_date' => $this->date($text('publish_date')),
            'sinopsi'      => $this->sinopsi($long('sinopsi')),
            'authors'      => $list('authors', '/' . preg_quote(self::LIST_SEPARATOR, '/') . '/'),
            'tags'         => $list('tags', self::TAG_SEPARATORS),
        ];
    }

    /** Mismos límites que el formulario (ValidatesWorkForm) y que el alta de autores y etiquetas */
    private function errorsOf(array $row): array
    {
        $validator = Validator::make($row, [
            'title'          => ['required', 'string', 'min:2', 'max:255'],
            'category'       => ['required', Rule::enum(WorkCategory::class)],
            'medium'         => ['required', Rule::enum(WorkMedium::class), function ($attribute, $value, $fail) use ($row) {
                if (($medium = WorkMedium::tryFrom((string) $value)) && $row['category'] && $medium->category()->value !== $row['category']) {
                    $fail(__('entities.csv.medium_category', ['medium' => __("filters.works.mediums.{$value}"), 'category' => $row['category']]));
                }
            }],
            'publish_date'   => ['nullable', 'date_format:Y-m-d'],
            'sinopsi'        => ['nullable', 'string', 'min:50'],
            'authors'        => ['required', 'array', 'min:1', 'max:10'],
            'authors.*'      => ['string', 'min:2', 'max:150'],
            'tags'           => ['required', 'array', 'min:1', 'max:10'],
            'tags.*'         => ['string', 'min:2', 'max:50'],
        ], [], $this->attributeNames());

        return $validator->errors()->all();
    }

    /** Lo que ve el editor de una fila */
    private function describe(array $row, array $errors): array
    {
        return [
            'row'          => $row['row'],
            'locale'       => $row['locale'],
            'title'        => $row['title'],
            'category'     => $row['category'],
            'medium'       => $row['medium'],
            'publish_date' => $row['publish_date'],
            // Solo si la trae, no el texto entero: la tabla sería ilegible
            'sinopsi'      => $row['sinopsi'] !== null,
            'authors'      => array_map(fn(string $name) => [
                'name'     => $name,
                'existing' => $this->existingAuthor($name)?->only(['id', 'slug', 'display_name']),
            ], $row['authors']),
            'tags'         => array_map(fn(string $name) => [
                'name'     => $name,
                'existing' => Tag::whereTranslationIs('name', $name)->first()?->only(['id', 'name']),
            ], $row['tags']),
            'duplicates'   => $errors === [] ? $this->duplicatesOf($row) : [],
            'errors'       => $errors,
        ];
    }

    /** @return string[] «Dune» o «Dune (en la papelera)» */
    private function duplicatesOf(array $row): array
    {
        return collect([$row['title']])
            ->flatMap(fn(string $title) => Work::possibleDuplicates($title, null, [], WorkMedium::tryFrom((string) ($row['medium'] ?? '')))->limit(5)->get())
            ->unique('id')
            ->map(fn(Work $work) => $work->title . ($work->trashed() ? ' ' . __('entities.in_trash') : ''))
            ->values()
            ->all();
    }

    /** Solo el nombre, entero. Sin descripción: vacía, no NULL (la columna no lo admite) */
    private function createAuthor(string $name): Author
    {
        $author = new Author(['name' => $name]);
        $author->replaceTranslations('description', []);
        $author->save();

        return $author;
    }

    /** Mismo autor = mismo slug (Author::possibleDuplicates). Los de la papelera no se reutilizan */
    private function existingAuthor(string $name): ?Author
    {
        return Author::possibleDuplicates($name, null, null)->withoutTrashed()->first();
    }

    /** Cabeceras propias o en español → nuestras columnas. Las desconocidas se ignoran */
    private function columnsOf(Collection $raw): array
    {
        return $raw->mapWithKeys(fn($value, $key) => [self::ALIASES[$key] ?? $key => $value])
            ->only(self::COLUMNS)
            ->all();
    }

    /**
     * Valor del enum aunque se escriba distinto: «Novela ligera», «novela_ligera», «Anime/Manga».
     * Si no encaja con ninguno, se deja tal cual para que la validación diga cuál está mal.
     */
    private function enumValue(string $enum, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = fn(string $v) => str_replace(['_', '-'], '', Str::slug($v));

        foreach ($enum::cases() as $case) {
            if ($key($case->value) === $key($value)) {
                return $case->value;
            }
        }

        return $value;
    }

    /** Caracteres, no bytes (mb_substr): una tilde o un kanji cuentan como uno. Sin espacios sueltos al final */
    private function sinopsi(?string $value): ?string
    {
        return $value === null ? null : rtrim(mb_substr($value, 0, self::SINOPSI_MAX));
    }

    private function mediumValue(?string $value): ?string
    {
        return self::MEDIUM_ALIASES[Str::slug((string) $value)] ?? $this->enumValue(WorkMedium::class, $value);
    }

    /** Y-m-d, o d/m/Y como lo guarda Excel en español. Lo demás se deja para que falle la validación */
    private function date(?string $value): ?string
    {
        if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $value)) {
            try {
                return Carbon::createFromFormat('!d/m/Y', $value)->format('Y-m-d');
            } catch (Throwable) {
                return $value;
            }
        }

        return $value;
    }

    /** «título (es)», «autores»… para los mensajes de error */
    private function attributeNames(): array
    {
        $names = __('entities.works.fields');

        return [
            'title'        => $names['title'],
            'category'     => $names['category'],
            'medium'       => $names['medium'],
            'publish_date' => $names['publish_date'],
            'sinopsi'      => $names['sinopsi'],
            'authors'      => $names['authors'],
            'authors.*'    => $names['authors'],
            'tags'         => $names['tags'],
            'tags.*'       => $names['tags'],
        ];
    }

    /** Idioma de los textos del CSV: el de la app en esta petición. Solo es o en */
    public static function locale(): string
    {
        return app()->getLocale() === 'es' ? 'es' : 'en';
    }

    private function failed(string $error): array
    {
        return ['token' => null, 'valid' => false, 'total' => 0, 'rows' => [], 'new_authors' => [], 'new_tags' => [], 'has_duplicates' => false, 'error' => $error];
    }

    private function cacheKey(int $userId, string $token): string
    {
        return "csv-import.{$userId}.{$token}";
    }
}
