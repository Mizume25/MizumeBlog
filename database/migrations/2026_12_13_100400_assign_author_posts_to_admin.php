<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Los artículos de autores (biografías) son de la comunidad: siempre se asocian a un administrador.
 * Los que firmaba un editor pasan al primer administrador y dejan de estar destacados: los destacados
 * son solo de posts de obras y gastaban el cupo del editor. Solo datos: no cambia el esquema ni updated_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');

        // Instalación nueva: aún no hay ni usuarios ni posts
        if ($admin === null) {
            return;
        }

        DB::table('posts')->whereNotNull('author_id')->update(['featured_at' => null, 'featured_by' => null]);

        DB::table('posts')
            ->whereNotNull('author_id')
            ->whereNotIn('user_id', DB::table('users')->where('role', 'admin')->pluck('id'))
            ->update(['user_id' => $admin]);
    }

    /** No se guarda quién los firmaba antes: no hay vuelta atrás */
    public function down(): void {}
};
