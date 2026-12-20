<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Series que agrupan obras («Sakura no Series») y universos que agrupan series («Nasuverso»).
 * Es la misma tabla: un universo es una serie que contiene otras (parent_id). Solo dan nombre y relación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            // Nombre sin mayúsculas ni tildes (StringList::key): evita «Fate» y «FATE»
            $table->string('name_key', 150)->unique();
            $table->foreignId('parent_id')->nullable()->constrained('series')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('works', function (Blueprint $table) {
            $table->foreignId('series_id')->nullable()->after('medium')->constrained('series')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->dropConstrainedForeignId('series_id');
        });

        Schema::dropIfExists('series');
    }
};
