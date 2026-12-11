<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una imagen reclamada o reportada se puede borrar (las reglas están en MediaPolicy): la fila de la
 * claim / del reporte se conserva con media_id = null y una copia de sus datos en `snapshot`
 * (la escribe Media::booted al borrarla). Antes la FK era restrictOnDelete y la imagen no se podía
 * borrar nunca, ni después de aceptar la reclamación.
 *
 * Los posts no lo necesitan: usan soft delete y la fila sigue existiendo.
 */
return new class extends Migration
{
    private const PIVOTS = ['claims_media', 'reports_media'];

    public function up(): void
    {
        foreach (self::PIVOTS as $pivot) {
            Schema::table($pivot, function (Blueprint $table) {
                $table->dropForeign(['media_id']);
            });

            Schema::table($pivot, function (Blueprint $table) {
                $table->unsignedBigInteger('media_id')->nullable()->change();
                $table->json('snapshot')->nullable()->after('media_id');
                $table->foreign('media_id')->references('id')->on('media')
                    ->nullOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        foreach (self::PIVOTS as $pivot) {
            Schema::table($pivot, function (Blueprint $table) {
                $table->dropForeign(['media_id']);
            });

            Schema::table($pivot, function (Blueprint $table) {
                $table->dropColumn('snapshot');
                $table->foreign('media_id')->references('id')->on('media')
                    ->restrictOnDelete()->cascadeOnUpdate();
            });
        }
    }
};
