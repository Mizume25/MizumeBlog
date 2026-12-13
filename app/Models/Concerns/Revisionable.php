<?php

namespace App\Models\Concerns;

use App\Enums\RevisionAction;
use App\Models\EntityRevision;
use App\Services\RevisionService;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Tickets de revisión de una ficha neutra (Work, Author, Tag) en entity_revisions.
 *
 * Los controladores guardan a través de RevisionService::record(), que deja UN ticket por envío
 * (campos, relaciones e imagen). Este trait es la red de seguridad: si alguien guarda el modelo
 * directamente (tinker, seeders, comandos), el cambio también queda registrado.
 *
 * Solo se guarda el diff; los campos traducibles se desglosan por idioma ("sinopsi.en").
 */
trait Revisionable
{
    /** Campos que no se registran: los pone el sistema o el administrador, no son contenido de la ficha. */
    protected function revisionIgnoredAttributes(): array
    {
        return [
            'id', 'slug', 'status', 'verified_at', 'created_by', 'home_at', 'home_order',
            'created_at', 'updated_at', 'deleted_at',
        ];
    }

    /** Relaciones N:M que forman parte de la ficha (se comparan por id) */
    protected function revisionRelations(): array
    {
        return [];
    }

    public function revisionImage(): ?string
    {
        return null;
    }

    public static function bootRevisionable(): void
    {
        static::created(fn(self $model) => $model->recordRevision(RevisionAction::Create, $model->revisionDiff(creating: true)));

        static::updated(function (self $model) {
            $diff = $model->revisionDiff(creating: false);

            if ($diff !== []) {
                $model->recordRevision(RevisionAction::Update, $diff);
            }
        });

        static::deleted(fn(self $model) => $model->recordRevision(RevisionAction::Delete, []));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn(self $model) => $model->recordRevision(RevisionAction::Restore, []));
        }
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(EntityRevision::class, 'revisable')->latest('id');
    }

    /**
     * Registra el cambio de una relación (authors, tags...) como arrays de ids.
     * Las relaciones belongsToMany no disparan eventos del modelo.
     */
    public function recordRelationChange(string $relation, array $old, array $new): void
    {
        $diff = EntityRevision::compare([$relation => $this->sortedIds($old)], [$relation => $this->sortedIds($new)]);

        if ($diff !== []) {
            $this->recordRevision(RevisionAction::Update, $diff);
        }
    }

    public function revisionState(): array
    {
        $state = $this->flattenForRevision($this->getAttributes());

        foreach ($this->revisionRelations() as $relation) {
            $query = $this->{$relation}();
            $state[$relation] = $this->sortedIds($query->pluck($query->getQualifiedRelatedKeyName())->all());
        }

        if ($collection = $this->revisionImage()) {
            $image = $this->media()->where('collection_name', $collection)->first();
            $state[$collection] = $image ? ['id' => $image->id, 'name' => $image->name, 'credit' => $image->credit] : null;
        }

        return $state;
    }

    /**
     * Diff de los atributos modificados: { campo: { old, new } }.
     * Válido en los eventos created/updated (los originales aún no se han sincronizado).
     */
    protected function revisionDiff(bool $creating): array
    {
        $dirty = $this->getDirty();

        return EntityRevision::compare(
            $creating ? [] : $this->flattenForRevision(array_intersect_key($this->getRawOriginal(), $dirty)),
            $this->flattenForRevision($dirty),
        );
    }

    /** Valores en bruto de la BD, sin los ignorados y con los traducibles separados por idioma. */
    private function flattenForRevision(array $attributes): array
    {
        $ignored = $this->revisionIgnoredAttributes();
        $translatable = method_exists($this, 'getTranslatableAttributes') ? $this->getTranslatableAttributes() : [];
        $flat = [];

        foreach ($attributes as $key => $value) {
            if (in_array($key, $ignored, true)) {
                continue;
            }

            if (! in_array($key, $translatable, true)) {
                $flat[$key] = $value;
                continue;
            }

            foreach (is_string($value) ? (json_decode($value, true) ?: []) : [] as $locale => $text) {
                $flat["{$key}.{$locale}"] = $text;
            }
        }

        return $flat;
    }

    /** @return int[] */
    private function sortedIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    protected function recordRevision(RevisionAction $action, array $changes): void
    {
        if (EntityRevision::isRecording()) {
            app(RevisionService::class)->ticket($this, $action, $changes);
        }
    }
}
