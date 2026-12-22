<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloque 6 · Accesibilidad multilenguaje: una revisión al día (accessibility:translations) con lo que le
 * falta en español o en inglés a obras, autores, etiquetas y textos del sitio. No es un ticket por ficha:
 * es UN aviso por día. Al crear el de hoy, el anterior se cierra solo (el nuevo ya lo contiene).
 *
 * Depende de: users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accessibility_reviews', function (Blueprint $table) {
            $table->id();
            $table->date('reviewed_on')->unique();              // su nombre: «Accesibilidad multilenguaje — AAAA-MM-DD»
            $table->enum('status', ['pending', 'resolved'])->default('pending')->index();
            // [{type, id, name, missing: {campo: [idiomas]}}] (TranslationAuditService)
            $table->json('items');
            $table->unsignedInteger('total');                   // fichas con algo sin traducir
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete(); // null + resolved = la cerró el sistema
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accessibility_reviews');
    }
};
