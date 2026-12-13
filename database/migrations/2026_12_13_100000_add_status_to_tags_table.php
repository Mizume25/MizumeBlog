<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los tags se moderan igual que works y authors (HasEntityStatus). Los que ya existen se dan por verificados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->enum('status', ['pending', 'verified'])->default('pending')->after('name');
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->foreignId('created_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
        });

        DB::table('tags')->update([
            'status'      => 'verified',
            'verified_at' => DB::raw('COALESCE(updated_at, created_at)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['status', 'verified_at']);
        });
    }
};
