<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El formulario de obras (WorkSchema) deja vacías la abreviatura y la fecha: no siempre se conocen.
 * La sinopsis también es opcional, pero su JSON vacío ya cabe en la columna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->string('abbreviation')->nullable()->change();
            $table->date('publish_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('works')->whereNull('abbreviation')->update(['abbreviation' => '']);
        DB::table('works')->whereNull('publish_date')->update(['publish_date' => DB::raw('DATE(created_at)')]);

        Schema::table('works', function (Blueprint $table) {
            $table->string('abbreviation')->nullable(false)->change();
            $table->date('publish_date')->nullable(false)->change();
        });
    }
};
