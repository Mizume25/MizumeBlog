<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reportes = moderación de la comunidad (las reclamaciones de derechos van en `claims`).
 * Quién reporta (solo usuarios verificados), por qué (ReportReason) y la respuesta del administrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            // Si se borra la cuenta, el reporte se conserva como auditoría
            $table->foreignId('user_id')->nullable()->after('id')
                ->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->string('reason', 30)->default('other')->after('user_id');
            $table->text('resolution_notes')->nullable()->after('resolved_by');
            $table->timestamp('resolved_at')->nullable()->after('resolution_notes');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['reason', 'resolution_notes', 'resolved_at']);
        });
    }
};
