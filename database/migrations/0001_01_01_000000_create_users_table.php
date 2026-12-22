<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloque 1 · Cuentas: usuarios, recuperación de contraseña y sesiones.
 * El resto de bloques depende de `users` (autoría, moderación, faltas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();                       // identificador público (rutas)
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            // Edad mínima y obras para adultos. Sin valor en las cuentas antiguas: se pide al entrar
            $table->date('birth_date')->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'user', 'editor'])->default('user');
            $table->string('google_id')->nullable();
            $table->string('avatar')->nullable();
            $table->unsignedTinyInteger('featured_quota')->default(1); // destacados propios permitidos (lo fija el admin)
            $table->rememberToken();
            $table->timestamps();
            // Última versión de las condiciones de la comunidad que aceptó (fichas, imágenes)
            $table->timestamp('community_terms_accepted_at')->nullable();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
