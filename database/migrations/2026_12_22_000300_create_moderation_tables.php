<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloque 4 · Moderación: tickets de las fichas, reportes de la comunidad, reclamaciones de derechos,
 * faltas, bloqueos, solicitudes de editor y condiciones que se aceptan al contribuir.
 *
 * Una imagen reportada o reclamada se puede borrar: la fila del pivote se conserva con media_id = null
 * y una copia de sus datos en `snapshot` (Media::booted).
 *
 * Depende de: users, catálogo (works) y contenido (posts, media).
 */
return new class extends Migration
{
    public function up(): void
    {
        /**
         * Tickets de revisión de las fichas (work, author, tag, series) y de sus imágenes. Los cambios ya están
         * aplicados: pending = un administrador aún no los ha mirado. Solo el diff; los resueltos se purgan.
         */
        Schema::create('entity_revisions', function (Blueprint $table) {
            $table->id();
            $table->morphs('revisable');
            $table->enum('action', ['create', 'update', 'delete', 'restore']);
            $table->json('changes');
            $table->text('reason')->nullable();                 // sin uso: no se pide motivo
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->enum('source', ['user', 'moderator', 'system'])->default('user');
            $table->json('flags')->nullable();                  // alertas de AnalyzeRevision
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('reverts_id')->nullable()->constrained('entity_revisions')->nullOnDelete();
            // Importación por CSV: sus tickets comparten este valor y se revisan como uno solo
            $table->uuid('batch')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'created_at']);            // cola de moderación
            $table->index(['user_id', 'created_at']);           // historial del usuario y ráfagas
            $table->index(['status', 'id']);                    // lista de tickets
            $table->index(['status', 'reviewed_at']);           // purga de los resueltos
            $table->index(['revisable_type', 'status']);        // filtro por ficha
        });

        /** Reportes de la comunidad: solo usuarios verificados. Si se borra la cuenta, el reporte se conserva */
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->string('reason', 30)->default('other');     // ReportReason
            $table->text('message');
            $table->enum('status', ['pending', 'resolved', 'rejected'])->default('pending');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            // Si es fundado: resultado (ReportOutcome), mensaje al autor y su plazo para corregir
            $table->string('outcome', 20)->nullable();
            $table->text('author_message')->nullable();
            $table->timestamp('author_due_at')->nullable();
            $table->timestamp('author_done_at')->nullable();
            $table->timestamp('ignored_checked_at')->nullable(); // plazo vencido ya atendido: una sola vez
            $table->timestamps();
        });

        Schema::create('reports_post', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports');
            $table->foreignId('post_id')->constrained('posts');
            $table->unique(['report_id', 'post_id']);
            $table->timestamps();
        });

        Schema::create('reports_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports');
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete()->cascadeOnUpdate();
            $table->json('snapshot')->nullable();
            $table->unique(['report_id', 'media_id']);
            $table->timestamps();
        });

        /**
         * Reclamaciones de derechos: sobre un post, una obra (y su portada) o cualquier página.
         * good_faith_at: cuándo declaró quien reclama que actúa de buena fe (DSA, art. 16).
         */
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('locale', 5)->default('es');         // la respuesta va en el mismo idioma
            $table->json('social_proof_url');
            $table->enum('status', ['pending_verification', 'under_review', 'approved', 'rejected'])
                ->default('pending_verification');
            $table->text('message');
            $table->string('target', 10)->default('post');      // ClaimTarget
            $table->foreignId('work_id')->nullable()->constrained('works')->nullOnDelete();
            $table->string('target_url', 255)->nullable();
            $table->timestamp('good_faith_at')->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->timestamp('verification_token_expires_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('claims_post', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claims_id')->constrained('claims')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->unique(['claims_id', 'post_id']);
            $table->timestamps();
        });

        Schema::create('claims_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claims_id')->constrained('claims')->cascadeOnDelete();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete()->cascadeOnUpdate();
            $table->json('snapshot')->nullable();
            $table->unique(['claims_id', 'media_id']);
            $table->timestamps();
        });

        /** Faltas automáticas, con gravedad y caducidad. Borrar la cuenta las borra; si se borra el post, se quedan sin él */
        Schema::create('violation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action');                           // ViolationType
            $table->string('severity')->default('light');       // ViolationSeverity
            $table->integer('attempts_count');
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('expires_at')->nullable()->index();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        /** Bloqueos. banned_by null = automático; expires_at null = permanente */
        Schema::create('banned_users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();                   // se consulta en cada entrada y registro
            $table->string('ip_address')->nullable()->index();
            $table->text('reason');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('purge_at')->nullable();          // permanentes: cuándo se borra su contenido
            $table->foreignId('banned_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        /** Solicitudes para ser editor */
        Schema::create('editor_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->string('status')->default('pending')->index();
            $table->string('locale', 5)->default('es');         // la respuesta va en el mismo idioma
            $table->text('reply')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        /** Condiciones que se aceptan al contribuir (ConsentContext) */
        Schema::create('consent_terms', function (Blueprint $table) {
            $table->id();
            $table->string('context', 30)->index();
            $table->json('body');                               // traducible
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_terms');
        Schema::dropIfExists('editor_requests');
        Schema::dropIfExists('banned_users');
        Schema::dropIfExists('violation_logs');
        Schema::dropIfExists('claims_media');
        Schema::dropIfExists('claims_post');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('reports_media');
        Schema::dropIfExists('reports_post');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('entity_revisions');
    }
};
