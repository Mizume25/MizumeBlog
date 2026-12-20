<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las series pasan a gestionarse en el taller: son fichas de la comunidad, con ticket de revisión y papelera.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('series', function (Blueprint $table) {
            $table->enum('status', ['pending', 'verified'])->default('pending')->after('parent_id');
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->foreignId('created_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->softDeletes();

            // Una serie borrada no bloquea su nombre: que no se repita lo comprueba ValidatesSeriesForm
            $table->dropUnique(['name_key']);
            $table->index('name_key');
        });

        DB::table('series')->update(['status' => 'verified', 'verified_at' => now()]);
    }

    public function down(): void
    {
        DB::table('series')->whereNotNull('deleted_at')->delete();

        Schema::table('series', function (Blueprint $table) {
            $table->dropIndex(['name_key']);
            $table->unique('name_key');
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['status', 'verified_at']);
        });
    }
};
