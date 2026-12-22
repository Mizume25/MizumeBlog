<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bloque 2 · Catálogo: fichas neutras de la comunidad (nadie es su dueño) y sus relaciones.
 * Etiquetas, series y universos, obras, autores, sus pivotes y de qué API vino cada ficha.
 *
 * Toda ficha se modera igual (HasEntityStatus): status pending → verified, verified_at cuándo pasó,
 * created_by solo es atribución. Cada cambio deja un ticket en entity_revisions (bloque 4).
 *
 * Depende de: users.
 */
return new class extends Migration
{
    private const STATUS = ['pending', 'verified'];

    private const CATEGORIES = ['literatura', 'animemanga'];

    /** App\Enums\WorkMedium. «poema» se enseña como «Poesía»: solo cambia el texto */
    private const MEDIUMS = ['libro', 'poema', 'novela_ligera', 'novela', 'anime', 'manga', 'pelicula', 'novela_visual', 'novela_web'];

    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->json('name');                               // traducible: {"es": ..., "en": ...}
            $table->enum('status', self::STATUS)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();                              // el borrado queda en entity_revisions y es reversible
        });

        /**
         * Series que agrupan obras («Sakura no Series») y universos que agrupan series («Nasuverso»):
         * un universo es una serie que contiene otras (parent_id).
         */
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            // Nombre sin mayúsculas ni tildes (StringList::key). No es único: una serie borrada no bloquea su nombre (ValidatesSeriesForm)
            $table->string('name_key', 150)->index();
            $table->foreignId('parent_id')->nullable()->constrained('series')->nullOnDelete();
            $table->enum('status', self::STATUS)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('works', function (Blueprint $table) {
            $table->id();
            $table->json('title');                              // traducible
            $table->string('slug')->unique();                   // siempre desde title.es; clave de las rutas
            $table->string('abbreviation')->nullable()->index(); // forma inglesa (AOT); detección de duplicados
            $table->json('synonyms')->nullable();               // títulos alternativos sin idioma, hasta 30
            $table->enum('category', self::CATEGORIES);
            $table->enum('medium', self::MEDIUMS);
            // Para mayores de 18: se oculta a quien no puede verla (User::canSeeAdultContent)
            $table->boolean('is_adult')->default(false)->index();
            $table->foreignId('series_id')->nullable()->constrained('series')->nullOnDelete();
            $table->date('publish_date')->nullable();           // solo si se conoce entera
            $table->json('sinopsi');                            // traducible
            $table->enum('status', self::STATUS)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Curación de la home (admin): null = no sale en la home
            $table->timestamp('home_at')->nullable();
            $table->unsignedSmallInteger('home_order')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->json('details')->nullable();                // según el medio (WorkDetails)
            $table->json('links')->nullable();                  // Wikipedia y páginas oficiales (WorkLink)

            $table->index(['home_at', 'home_order']);
        });

        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('pseudonym')->nullable();
            $table->string('slug')->unique();                   // desde display_name
            $table->smallInteger('birth_year')->nullable();     // con signo: años a. C. Se admiten estimaciones
            $table->json('description');                        // traducible
            $table->enum('status', self::STATUS)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Todo autor necesita al menos una identidad. SQLite no admite ADD CONSTRAINT (tests en memoria)
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('
                ALTER TABLE authors ADD CONSTRAINT authors_identity_check
                CHECK (name IS NOT NULL OR last_name IS NOT NULL OR pseudonym IS NOT NULL)
            ');
        }

        Schema::create('works_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('authors');
            $table->foreignId('work_id')->constrained('works');
            $table->unique(['author_id', 'work_id']);
            $table->timestamps();
        });

        Schema::create('works_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tag_id')->constrained('tags');
            $table->foreignId('work_id')->constrained('works');
            $table->unique(['tag_id', 'work_id']);
            $table->timestamps();
        });

        /**
         * De dónde vino cada obra o autor importado («el libro 312460 de Hardcover»): no importar dos veces,
         * enlazar a la fuente y bloquear los textos importados. Nunca se guarda la respuesta de la API.
         */
        Schema::create('external_references', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20);
            $table->string('external_id', 50);
            $table->morphs('referenceable');
            $table->string('url', 255)->nullable();
            $table->string('cover_url', 500)->nullable();
            $table->json('locked_fields')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            // El tipo distingue una obra de una persona con el mismo número (AniList)
            $table->unique(['source', 'external_id', 'referenceable_type'], 'external_references_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_references');
        Schema::dropIfExists('works_tags');
        Schema::dropIfExists('works_authors');
        Schema::dropIfExists('authors');
        Schema::dropIfExists('works');
        Schema::dropIfExists('series');
        Schema::dropIfExists('tags');
    }
};
