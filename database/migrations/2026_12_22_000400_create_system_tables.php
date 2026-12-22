<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bloque 5 · Sistema: tareas automáticas del backoffice y conexiones con Google Drive.
 *
 * Depende de: users.
 */
return new class extends Migration
{
    public function up(): void
    {
        /** Tareas que el admin enciende y apaga (ScheduleController). booted = false: manual */
        Schema::create('scheduled_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->boolean('booted')->default(false);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        // Curación de la home: la web la necesita desde el principio y empieza en manual (ScheduledTask::HOME_WORKS)
        DB::table('scheduled_tasks')->insert([
            'key' => 'home_works', 'booted' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        /** Google Drive de un usuario (copia de seguridad e imágenes). Aparte de users: el token nunca viaja en auth.user */
        Schema::create('drive_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('refresh_token');                      // cifrado (cast encrypted)
            $table->string('status', 20)->default('connected'); // DriveStatus
            $table->string('folder_id')->nullable();            // última copia completa
            $table->string('pending_folder_id')->nullable();    // la que se está haciendo
            $table->string('batch_id')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_backup_at')->nullable();
            $table->string('last_error', 30)->nullable();       // DriveError, no el mensaje de Google
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_connections');
        Schema::dropIfExists('scheduled_tasks');
    }
};
