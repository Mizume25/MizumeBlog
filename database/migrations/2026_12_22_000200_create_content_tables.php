<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bloque 3 · Contenido: posts, comentarios, imágenes (Spatie Media Library) y citas.
 *
 * Un artículo pertenece a UNA obra o a UN autor (columna directa, sin pivote):
 * - unique(user_id, work_id): un usuario escribe un solo post por obra.
 * - unique(author_id): un autor tiene una única biografía, de la comunidad.
 * El resto de tipos (legality, community, policies) no apuntan a ninguno.
 *
 * Depende de: users y catálogo (works, authors).
 */
return new class extends Migration
{
    private const POST_TYPES = ['article', 'legality', 'community', 'policies'];

    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->json('title');                              // traducible
            $table->json('description')->nullable();            // traducible
            $table->string('code')->nullable()->unique();       // carpeta del contenido (.md) en disco
            $table->enum('type', self::POST_TYPES)->default('community');
            $table->enum('audience', ['users', 'editors'])->nullable(); // solo políticas (PolicyAudience)
            $table->date('publish_date')->nullable()->index();  // null = borrador
            $table->timestamp('announced_at')->nullable();      // textos legales: aviso de cambio en la home
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('work_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained()->restrictOnDelete();
            // Destacados: featured_by = user_id consume el cupo del autor; si lo pone un admin, no
            $table->timestamp('featured_at')->nullable()->index();
            $table->foreignId('featured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->timestamp('terms_accepted_at')->nullable(); // condiciones aceptadas al publicar
            // Oculto (retirado, baja o baneo de su autor): desde cuándo, para los 30 días, y por qué (PostHiddenReason)
            $table->timestamp('hidden_at')->nullable()->index();
            $table->string('hidden_reason', 20)->nullable();

            $table->unique(['user_id', 'work_id']);             // los NULL no colisionan
            $table->unique('author_id');
        });

        // SQLite no admite ADD CONSTRAINT (tests en memoria)
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("
                ALTER TABLE posts ADD CONSTRAINT posts_article_target_check CHECK (
                    (type = 'article' AND ((work_id IS NULL) <> (author_id IS NULL)))
                    OR (type <> 'article' AND work_id IS NULL AND author_id IS NULL)
                )
            ");
        }

        /** Comentarios de un post; parent_id: respuesta a otro comentario */
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->text('description');
            $table->date('publish_date')->default(DB::raw('CURRENT_DATE'));
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('post_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->restrictOnDelete()->cascadeOnUpdate();
            $table->timestamps();
        });

        /** Spatie Media Library: portadas, fotos, galerías de posts y mediateca */
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->morphs('model');
            $table->uuid()->nullable()->unique();
            $table->string('collection_name');
            $table->string('name');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->string('disk');
            $table->string('conversions_disk')->nullable();
            $table->unsignedBigInteger('size');
            $table->json('manipulations');
            $table->json('custom_properties');
            $table->json('generated_conversions');
            $table->json('responsive_images');
            $table->unsignedInteger('order_column')->nullable()->index();
            $table->nullableTimestamps();
        });

        /** Citas de la barra lateral: texto libre, sin vincular a obras */
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->json('quote');                              // traducible
            $table->string('source_title', 150);
            $table->string('source_author', 150);
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->timestamps();
            $table->index(['source_author', 'source_title']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('media');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('posts');
    }
};
