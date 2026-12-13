<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Papelera de los posts del taller: borrar (soft delete) y restaurar. */
class PostTrashTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->user = User::factory()->editor()->create();
        $this->actingAs($this->user);
    }

    private function article(?User $user = null): Post
    {
        return Post::factory()->ownedBy($user ?? $this->user)->forWork(Work::factory()->create())
            ->create(['publish_date' => now()->subDay()->toDateString()]);
    }

    /** @return int[] */
    private function listed(array $query = []): array
    {
        $ids = [];
        $this->get(route('panel.workshop.posts', $query))->assertOk()->assertInertia(function (Assert $page) use (&$ids) {
            $ids = array_column($page->toArray()['props']['paginated']['data'], 'id');
        });

        return $ids;
    }

    public function test_borrar_y_restaurar(): void
    {
        $post = $this->article();
        $kept = $this->article();

        $this->delete(route('panel.posts.destroy', $post))->assertRedirect()->assertSessionHas('success');
        $this->assertSoftDeleted($post);

        $this->assertSame([$kept->id], $this->listed());
        $this->assertSame([$post->id], $this->listed(['status' => 'trash']));
        $this->get(route('panel.workshop.posts'))->assertInertia(fn(Assert $page) => $page->where('stats.trash', 1)->where('stats.publish', 1));

        // En la papelera no se puede ver ni editar
        $this->get(route('works.posts.show', [$post->work, $post->id]))->assertNotFound();
        $this->get(route('panel.posts.edit', $post->id))->assertNotFound();

        $this->put(route('panel.posts.restore', $post->id))->assertRedirect()->assertSessionHas('success');
        $this->assertNotSoftDeleted($post);
        $this->assertSame([], $this->listed(['status' => 'trash']));
    }

    public function test_solo_su_autor_y_solo_articulos(): void
    {
        $other = $this->article(User::factory()->editor()->create());
        $this->delete(route('panel.posts.destroy', $other))->assertForbidden();
        $other->delete();
        $this->put(route('panel.posts.restore', $other->id))->assertForbidden();
        $this->assertSame([], $this->listed(['status' => 'trash']));

        $admin = User::factory()->admin()->create();
        $legal = Post::factory()->ownedBy($admin)->create(['type' => 'legality', 'code' => 'aviso-legal', 'work_id' => null, 'author_id' => null]);
        $this->actingAs($admin)->delete(route('panel.posts.destroy', $legal))->assertForbidden();
    }

    public function test_no_se_restaura_si_su_obra_ya_no_existe(): void
    {
        $post = $this->article();
        $post->delete();
        $post->work->delete();

        $this->put(route('panel.posts.restore', $post->id))->assertSessionHas('error');
        $this->assertSoftDeleted($post);
        $this->assertSame([$post->id], $this->listed(['status' => 'trash']));
    }

    public function test_al_vaciar_una_pagina_se_vuelve_a_la_anterior(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->article();
        }

        $this->get(route('panel.workshop.posts', ['page' => 2]))->assertRedirect(route('panel.workshop.posts', ['page' => 1]));
    }
}
