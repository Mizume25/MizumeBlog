<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * De dónde vino cada obra o autor importado: «esta obra es el libro 312460 de Hardcover».
 * Sirve para no importar dos veces lo mismo, enlazar a la fuente y bloquear los textos importados.
 * Nunca se guarda la respuesta de la API.
 */
return new class extends Migration
{
    public function up(): void
    {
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
    }
};
