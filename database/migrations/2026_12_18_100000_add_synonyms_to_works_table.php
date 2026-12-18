<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Títulos alternativos de una obra («Shingeki no Kyojin», «SnK», «進撃の巨人»): lista sin idioma,
 * hasta 30. El buscador y el aviso de duplicados la miran (work-synonyms.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->json('synonyms')->nullable()->after('abbreviation');
        });
    }

    public function down(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->dropColumn('synonyms');
        });
    }
};
