<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\ViolationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Censura de comentarios (CensorsProfanity) y quién puede editarlos y borrarlos (CommentPolicy). */
class CommentCensorTest extends TestCase
{
    use RefreshDatabase;

    private Post $post;
    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->post = Post::factory()->create();
        $this->reader = User::factory()->create();
    }

    private function publish(string $body, ?int $parent = null)
    {
        return $this->actingAs($this->reader)->from('/')->post(route('comments.store'), [
            'body' => $body, 'post_id' => $this->post->id, 'parent_id' => $parent,
        ]);
    }

    private function comment(User $user, array $extra = []): Comment
    {
        return Comment::create(['description' => 'Un comentario normal', 'post_id' => $this->post->id, 'user_id' => $user->id, ...$extra]);
    }

    public function test_rechaza_en_espanol_ingles_y_mezcla(): void
    {
        foreach ([
            'vaya puta mierda de final'   => ['puta', 'mierda'],
            'm1erda de libro, p.u.t.a'    => ['m1erda', 'p.u.t.a'],
            'this is fucking shit'        => ['fucking', 'shit'],
            'menuda mierda, you bitch'    => ['mierda', 'bitch'],
            'el negro de mierda'          => ['mierda'],
            'una m*erda de libro'         => ['m*erda'],
        ] as $text => $banned) {
            $this->publish($text)->assertSessionHasErrors('body')->assertSessionMissing('success');

            // El aviso dice qué hay que cambiar
            $message = session('errors')->first('body');
            foreach ($banned as $word) {
                $this->assertStringContainsString($word, $message);
            }
            $this->assertStringNotContainsString('negro', $message);
        }

        $this->assertSame(0, Comment::count());
        $this->assertSame(1, ViolationLog::where('action', 'comment_profanity')->where('user_id', $this->reader->id)->count());
        $this->assertSame(10, ViolationLog::first()->attempts_count);
        $this->assertSame($this->post->id, ViolationLog::first()->post_id);
    }

    public function test_no_censura_palabras_corrientes_ni_titulos(): void
    {
        foreach ([
            'Adiós, hasta luego. Qué triste la muerte del perro',
            'Philip K. Dick, Moby Dick, Hell Girl',
            'Es una obra de **terror** muy *buena*, de 10 (sobre 10)',
        ] as $text) {
            $this->publish($text)->assertSessionHas('success');
            $this->assertSame($text, Comment::latest('id')->first()->description);
        }

        $this->assertSame(0, ViolationLog::count());
    }

    public function test_rechaza_al_editar_y_en_respuestas(): void
    {
        $parent = $this->comment($this->reader);

        $this->publish('eres un gilipollas', $parent->id)->assertSessionHasErrors('body');
        $this->assertSame(0, $parent->replies()->count());

        // Al editar se conserva el texto anterior
        $this->put(route('comments.update', $parent), ['body' => 'vaya mierda de libro'])->assertSessionHasErrors('body');
        $this->assertSame('Un comentario normal', $parent->fresh()->description);
        $this->assertSame(1, ViolationLog::count());

        // Corregido, entra
        $this->put(route('comments.update', $parent), ['body' => 'vaya libro más flojo'])->assertSessionHas('success');
        $this->assertSame('vaya libro más flojo', $parent->fresh()->description);

        // Un comentario antiguo ya tapado se puede editar
        $this->put(route('comments.update', $parent), ['body' => 'vaya ****** de libro'])->assertSessionHas('success');
        $this->assertSame(1, ViolationLog::count());
    }

    public function test_limites_del_texto(): void
    {
        $this->publish(str_repeat('a', 2001))->assertSessionHasErrors('body');

        $comment = $this->comment($this->reader);
        $this->put(route('comments.update', $comment), ['body' => str_repeat('a', 2001)])->assertSessionHasErrors('body');
    }

    public function test_edita_solo_el_autor_y_borra_el_autor_o_un_admin(): void
    {
        $comment = $this->comment($this->reader);
        $reply = $this->comment($this->post->user, ['parent_id' => $comment->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs(User::factory()->create())->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->put(route('comments.update', $comment), ['body' => 'Otro texto'])->assertForbidden();

        $this->actingAs($admin)->put(route('comments.update', $comment), ['body' => 'Otro texto'])->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertSessionHas('success');

        $this->assertNull($comment->fresh());
        $this->assertNull($reply->fresh());
    }

    public function test_comando_para_los_comentarios_antiguos(): void
    {
        $comment = $this->comment($this->reader);
        DB::table('comments')->where('id', $comment->id)->update(['description' => 'vaya mierda']);

        $this->artisan('comments:censor --dry-run')->assertSuccessful();
        $this->assertSame('vaya mierda', $comment->fresh()->description);

        $this->artisan('comments:censor')->assertSuccessful();
        $this->assertSame('vaya ******', $comment->fresh()->description);
    }
}
