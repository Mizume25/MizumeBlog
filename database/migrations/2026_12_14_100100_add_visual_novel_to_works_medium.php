<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Medio nuevo: novela visual (App\Enums\WorkMedium). */
return new class extends Migration
{
    private const MEDIUMS = ['libro', 'poema', 'novela_ligera', 'novela', 'anime', 'manga', 'pelicula'];

    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->enum('medium', [...self::MEDIUMS, 'novela_visual'])->change();
        });
    }

    public function down(): void
    {
        // También las de la papelera. Cambiarles el medio sin preguntar falsearía su ficha
        if (DB::table('works')->where('medium', 'novela_visual')->exists()) {
            throw new RuntimeException('Hay novelas visuales: cámbiales el medio antes de deshacer esta migración.');
        }

        Schema::table('works', function (Blueprint $table) {
            $table->enum('medium', self::MEDIUMS)->change();
        });
    }
};
