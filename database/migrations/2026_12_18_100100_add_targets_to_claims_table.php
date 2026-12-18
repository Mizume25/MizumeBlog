<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las reclamaciones dejan de ser solo de posts: también de una obra (y su portada) o de cualquier página
 * de la web. good_faith_at: cuándo declaró quien reclama que actúa de buena fe (DSA, art. 16).
 * Las antiguas quedan como «post» y sin declaración.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('target', 10)->default('post')->after('message');
            $table->foreignId('work_id')->nullable()->after('target')->constrained('works')->nullOnDelete();
            $table->string('target_url', 255)->nullable()->after('work_id');
            $table->timestamp('good_faith_at')->nullable()->after('target_url');
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_id');
            $table->dropColumn(['target', 'target_url', 'good_faith_at']);
        });
    }
};
