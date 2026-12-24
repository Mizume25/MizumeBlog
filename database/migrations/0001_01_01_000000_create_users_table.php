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
            $table->string('locale', 2)->nullable();                    // idioma de sus correos
            // Conservar sus posts si deja de ser editor; null = nunca lo fue
            $table->boolean('keeps_posts')->nullable();
            $table->timestamp('keeps_posts_announced_at')->nullable();  // aviso único (editors:announce-keeps-posts)
            // Por qué dejó de ser editor (se le enseña). Se vacía si vuelve a serlo
            $table->timestamp('editor_left_at')->nullable();
            $table->text('editor_left_reason')->nullable();             // null si lo pidió él
            $table->boolean('editor_left_by_admin')->default(false);
            $table->timestamp('deletion_requested_at')->nullable();     // cuenta a la espera del ZIP
            $table->timestamp('contributions_exported_at')->nullable(); // último ZIP generado con éxito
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
