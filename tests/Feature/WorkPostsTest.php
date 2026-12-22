<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Work::publishedPosts() y Work::hasPosts() */
class WorkPostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_posts_publicados_esta_vacia(): void
    {
        $work = Work::factory()->create();
        Post::factory()->forWork($work)->ownedBy(User::factory()->editor()->create())->draft()->create();
        Post::factory()->forWork($work)->ownedBy(User::factory()->editor()->create())->create(['publish_date' => now()->addWeek()->toDateString()]);

        $this->assertFalse($work->hasPosts());
        $this->assertCount(0, $work->publishedPosts());
    }

    public function test_devuelve_solo_los_publicados_de_esa_obra_y_el_mas_reciente_primero(): void
    {
        $work = Work::factory()->create();
        $old = Post::factory()->forWork($work)->ownedBy(User::factory()->editor()->create())->create(['publish_date' => '2025-01-10']);
        $new = Post::factory()->forWork($work)->ownedBy(User::factory()->editor()->create())->create(['publish_date' => '2026-06-01']);
        $deleted = Post::factory()->forWork($work)->ownedBy(User::factory()->editor()->create())->create();
        $deleted->delete();
        Post::factory()->forWork(Work::factory()->create())->create();

        $this->assertTrue($work->hasPosts());
        $posts = $work->publishedPosts();
        $this->assertSame([$new->id, $old->id], $posts->pluck('id')->all());
        $this->assertTrue($posts->every(fn(Post $post) => $post->relationLoaded('user')));
    }
}
