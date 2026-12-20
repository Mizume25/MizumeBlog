<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A quién va dirigida una política (App\Enums\PolicyAudience). null en el resto de posts.
 * Las que ya existían son todas para editores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->enum('audience', ['users', 'editors'])->nullable()->after('type');
        });

        DB::table('posts')->where('type', 'policies')->update(['audience' => 'editors']);
    }

    public function down(): void
    {
        Schema::table('posts', fn(Blueprint $table) => $table->dropColumn('audience'));
    }
};
