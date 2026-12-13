<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conexión de un usuario con su Google Drive (copia de seguridad e imágenes).
 * Aparte de `users` para que el token no viaje nunca en `auth.user`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drive_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            /** Cifrado (cast `encrypted`) */
            $table->text('refresh_token');

            /** DriveStatus: connected · running (copia en marcha) · expired (hay que reconectar) */
            $table->string('status', 20)->default('connected');

            /** Carpeta de la última copia completa y de la que se está haciendo */
            $table->string('folder_id')->nullable();
            $table->string('pending_folder_id')->nullable();

            $table->string('batch_id')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_backup_at')->nullable();

            /** DriveError: motivo de la última copia fallida, no el mensaje de Google */
            $table->string('last_error', 30)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_connections');
    }
};
