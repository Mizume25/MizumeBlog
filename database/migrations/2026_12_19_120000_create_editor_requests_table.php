<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Solicitudes de usuarios para ser editores (EditorRequest) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editor_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->string('status')->default('pending')->index();
            // Idioma en que se envió: la respuesta se manda en el mismo
            $table->string('locale', 5)->default('es');
            $table->text('reply')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editor_requests');
    }
};
