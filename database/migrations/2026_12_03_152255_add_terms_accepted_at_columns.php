<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', fn(Blueprint $t) => $t->timestamp('terms_accepted_at')->nullable());
        Schema::table('users', fn(Blueprint $t) => $t->timestamp('community_terms_accepted_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('posts', fn(Blueprint $t) => $t->dropColumn('terms_accepted_at'));
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn('community_terms_accepted_at'));
    }
};
