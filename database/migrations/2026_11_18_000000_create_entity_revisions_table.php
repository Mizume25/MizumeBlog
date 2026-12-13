<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tickets de revisión de las fichas neutras (work, author, tag) y de sus imágenes (media).
 *
 * Los cambios ya están aplicados siempre. status = pending → un administrador aún no los ha mirado.
 *
 * Solo se guarda el diff: { "sinopsi.en": { "old": ..., "new": ... }, "authors": { "old": [1,2], "new": [1,3] } }
 * No es un historial: los tickets resueltos se borran a las 24 horas (EntityRevision::prunable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entity_revisions', function (Blueprint $table) {
            $table->id();
            $table->morphs('revisable');                                    // morphMap: work | author | tag | media
            $table->enum('action', ['create', 'update', 'delete', 'restore']);
            $table->json('changes');
            $table->text('reason')->nullable();                             // sin uso: no se pide motivo
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->enum('source', ['user', 'moderator', 'system'])->default('user');
            $table->json('flags')->nullable();                              // alertas de AnalyzeRevision

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('reverts_id')->nullable()->constrained('entity_revisions')->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'created_at']);                        // cola de moderación
            $table->index(['user_id', 'created_at']);                       // historial del usuario y ráfagas
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_revisions');
    }
};
