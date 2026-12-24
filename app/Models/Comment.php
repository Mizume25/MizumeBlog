<?php

namespace App\Models;

use App\Models\Concerns\CensorsProfanity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{   
    use HasFactory;
    use CensorsProfanity;

    //Modelo de Comentario
    protected $fillable = [
        'description',
        'publish_date',
        'user_id',
        'post_id',
        'parent_id'
    ];

    /** Longitud máxima del texto (validación de crear y editar) */
    public const MAX_LENGTH = 2000;


    /**
     * Comentarios Respuesta Relacionado
     * @return HasMany 
     */
    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    /**
     * Respuesta en relacion a un padre
     * @return BelongsTo 
     */
    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    
    /**
     * Hilo de un post: comentarios principales (más recientes primero) con sus respuestas y autores
     */
    public function scopeThreadOf(Builder $query, int $postId): Builder
    {
        return $query
            ->where('post_id', $postId)
            ->whereNull('parent_id')
            ->with(['user:id,uuid,name,avatar', 'replies.user:id,uuid,name,avatar'])
            ->latest('id');
    }

    public function reply(): bool
    {
        return !is_null($this->parent_id);
    }

    /** Borra los comentarios de un usuario y, como al borrar uno, sus respuestas, sean de quien sean */
    public static function purgeThreadsOf(User $user): void
    {
        $ids = static::query()->where('user_id', $user->id)->pluck('id');

        // Respuestas a respuestas: se baja hasta que no quedan más
        for ($level = $ids; $level->isNotEmpty(); ) {
            $level = static::query()->whereIn('parent_id', $level)->pluck('id')->diff($ids);
            $ids = $ids->merge($level);
        }

        // parent_id no deja borrar a quien tiene respuestas: primero se sueltan
        static::query()->whereKey($ids)->toBase()->update(['parent_id' => null]);
        static::query()->whereKey($ids)->delete();
    }

    /**
     * @return User
     * Comentarios relativos a un Usuario
     */
    public function user() 
    {
        
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return Post
     * Comentario relativo a un post
     */
    public function post() 
    {
        return $this->belongsTo(Post::class, 'post_id');
    }
}
