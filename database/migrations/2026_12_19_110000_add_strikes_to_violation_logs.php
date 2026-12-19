<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sistema automático de faltas: gravedad y caducidad en violation_logs, y baneos temporales y automáticos.
 * Los FK se sueltan y se vuelven a poner en llamadas aparte: SQLite (tests) reconstruye la tabla en cada una.
 */
return new class extends Migration
{
    /** Acciones antiguas → [acción nueva, gravedad] */
    private const RENAMED = [
        'unauthorized_update'    => ['unauthorized_access', 'medium'],
        'unauthorized_delete'    => ['unauthorized_access', 'medium'],
        'expired_permission_use' => ['unauthorized_access', 'medium'],
        'rate_limit_exceeded'    => ['rate_limit', 'light'],
    ];

    public function up(): void
    {
        Schema::table('violation_logs', function (Blueprint $table) {
            $table->string('severity')->default('light')->after('action');
            $table->timestamp('expires_at')->nullable()->index()->after('post_id');
        });

        foreach (self::RENAMED as $old => [$new, $severity]) {
            DB::table('violation_logs')->where('action', $old)->update(['action' => $new, 'severity' => $severity]);
        }

        // Las faltas que ya existían caducan a los meses de crearse, como las nuevas
        DB::table('violation_logs')->orderBy('id')->each(fn(object $log) => DB::table('violation_logs')
            ->where('id', $log->id)
            ->update(['expires_at' => Carbon::parse($log->created_at)->addMonths((int) config('strikes.expires_months'))]));

        Schema::table('violation_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['post_id']);
        });

        Schema::table('violation_logs', function (Blueprint $table) {
            // Borrar la cuenta o el post borra también sus faltas (antes lo impedía)
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('post_id')->references('id')->on('posts')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::table('banned_users', function (Blueprint $table) {
            $table->dropForeign(['banned_by']);
        });

        Schema::table('banned_users', function (Blueprint $table) {
            $table->unsignedBigInteger('banned_by')->nullable()->change();   // null = automático
            $table->string('ip_address')->nullable()->change();
            $table->timestamp('expires_at')->nullable()->after('reason');    // null = permanente
        });

        Schema::table('banned_users', function (Blueprint $table) {
            $table->foreign('banned_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        // Los baneos automáticos no caben en el esquema antiguo (banned_by obligatorio)
        DB::table('banned_users')->whereNull('banned_by')->delete();
        DB::table('banned_users')->whereNull('ip_address')->update(['ip_address' => '']);

        Schema::table('banned_users', function (Blueprint $table) {
            $table->dropForeign(['banned_by']);
        });

        Schema::table('banned_users', function (Blueprint $table) {
            $table->dropColumn('expires_at');
            $table->unsignedBigInteger('banned_by')->nullable(false)->change();
            $table->string('ip_address')->nullable(false)->change();
        });

        Schema::table('banned_users', function (Blueprint $table) {
            $table->foreign('banned_by')->references('id')->on('users');
        });

        Schema::table('violation_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['post_id']);
            $table->dropIndex(['expires_at']);
        });

        Schema::table('violation_logs', function (Blueprint $table) {
            $table->dropColumn(['severity', 'expires_at']);
        });

        Schema::table('violation_logs', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('post_id')->references('id')->on('posts')->restrictOnDelete()->cascadeOnUpdate();
        });
    }
};
