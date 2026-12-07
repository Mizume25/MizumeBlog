<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fecha de verificación de las fichas (works y authors comparten HasEntityStatus).
 * status sigue siendo la fuente del estado; verified_at dice cuándo pasó a verified
 * (el trait la mantiene al guardar). Las ya verificadas no tienen fecha real: se aproxima con updated_at.
 */
return new class extends Migration
{
    private const TABLES = ['works', 'authors'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->timestamp('verified_at')->nullable()->after('status');
            });

            DB::table($table)
                ->where('status', 'verified')
                ->update(['verified_at' => DB::raw('COALESCE(updated_at, created_at)')]);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('verified_at');
            });
        }
    }
};
