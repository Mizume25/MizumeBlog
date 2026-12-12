<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tareas automáticas que el admin enciende y apaga desde el backoffice (ScheduleController).
 * booted = true: el scheduler la ejecuta en cada pasada; false: manual, nunca se ejecuta sola.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->boolean('booted')->default(false);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        // Curación de la home: empieza en manual
        DB::table('scheduled_tasks')->insert([
            'key' => 'home_works', 'booted' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_tasks');
    }
};
