<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lista de tickets (por estado y ficha, siempre ordenada con id) y purga de los resueltos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entity_revisions', function (Blueprint $table) {
            $table->index(['status', 'id']);
            $table->index(['status', 'reviewed_at']);
            $table->index(['revisable_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('entity_revisions', function (Blueprint $table) {
            $table->dropIndex(['status', 'id']);
            $table->dropIndex(['status', 'reviewed_at']);
            $table->dropIndex(['revisable_type', 'status']);
        });
    }
};
