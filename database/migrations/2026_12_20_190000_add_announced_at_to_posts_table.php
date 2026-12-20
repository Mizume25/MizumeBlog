<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Textos legales: cuándo se avisó en la home de que han cambiado (Post::scopeAnnounced). null = sin aviso */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('announced_at')->nullable()->after('publish_date');
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn(Blueprint $table) => $table->dropColumn('announced_at'));
    }
};
