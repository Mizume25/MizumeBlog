<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ClaimTarget;
use App\Models\Media;
use App\Models\Work;
use Inertia\Testing\AssertableInertia as Assert;
use App\Models\Claim;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ClaimReceivedNotification;
use App\Notifications\ClaimResolvedNotification;
use App\Notifications\ClaimVerificationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Formulario público de reclamaciones: claims.create / claims.store / claims.verify (Public\ClaimController).
 * Una claim solo se envía; la lista y la resolución son del backoffice.
 */
class ClaimFormTest extends TestCase
{
    use RefreshDatabase;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Notification::fake();

        $this->post = Post::factory()->create(['publish_date' => now()->subDay()->toDateString()]);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'post_id' => $this->post->id,
            'name'    => 'Hokusai Katsushika',
            'email'   => 'hokusai@example.com',
            'message' => str_repeat('Esta imagen es mía y no tiene crédito. ', 3),
            'proofs'  => ['https://www.artstation.com/hokusai'],
            'media'   => [],
            'good_faith' => true,
            ...$overrides,
        ];
    }

    public function test_sidebar_opens_the_form_without_a_post(): void
    {
        $draft = Post::factory()->draft()->create();

        $this->get(route('claims.create'))
            ->assertOk()
            ->assertInertia(fn($page) => $page->component('forms/claim')
                ->where('post', null)
                ->where('media', [])
                ->where('claimant', null)
                // En la lista solo los publicados
                ->has('posts', 1)
                ->where('posts.0.id', $this->post->id)
                ->etc());

        $this->assertNotSame($draft->id, $this->post->id);
    }

    public function test_coming_from_a_post_it_is_already_chosen(): void
    {
        $this->get(route('claims.create', ['post' => $this->post->id]))
            ->assertOk()
            ->assertInertia(fn($page) => $page->component('forms/claim')
                ->where('post.id', $this->post->id)
                ->etc());
    }

    public function test_unpublished_post_cannot_be_claimed(): void
    {
        $draft = Post::factory()->draft()->create();

        $this->get(route('claims.create', ['post' => $draft->id]))
            ->assertInertia(fn($page) => $page->where('post', null)->etc());

        $this->post(route('claims.store'), $this->payload(['post_id' => $draft->id]))
            ->assertSessionHasErrors('post_id');

        $this->post(route('claims.store'), $this->payload(['post_id' => null]))
            ->assertSessionHasErrors('post_id');

        $this->assertSame(0, Claim::count());
    }

    public function test_guest_claim_is_pending_and_sends_the_verification_email(): void
    {
        $this->post(route('claims.store'), $this->payload())
            ->assertRedirect()
            ->assertSessionHas('success');

        $claim = Claim::sole();
        $this->assertSame(ClaimStatus::PendingVerification, $claim->status);
        $this->assertSame(['https://www.artstation.com/hokusai'], $claim->social_proof_url);
        $this->assertTrue($claim->posts->contains($this->post));

        Notification::assertSentTo(
            new AnonymousNotifiable,
            ClaimVerificationNotification::class,
            fn($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'hokusai@example.com',
        );

        // Sin verificar no se avisa a la administración
        Notification::assertNotSentTo(new AnonymousNotifiable, ClaimReceivedNotification::class);

        // El enlace del email la pasa a revisión, y solo sirve una vez
        $this->get(route('claims.verify', $claim->verification_token))->assertSessionHas('success');
        $this->assertSame(ClaimStatus::UnderReview, $claim->fresh()->status);
        $this->get(route('claims.verify', $claim->verification_token))->assertSessionHas('error');

        $this->assertAdminNotifiedOnce();
    }

    private function assertAdminNotifiedOnce(): void
    {
        Notification::assertSentToTimes(new AnonymousNotifiable, ClaimReceivedNotification::class, 1);
        Notification::assertSentTo(
            new AnonymousNotifiable,
            ClaimReceivedNotification::class,
            fn($n, $channels, $notifiable) => $notifiable->routes['mail'] === config('mail.claims')
                && str_contains(implode(' ', $n->toMail($notifiable)->introLines), $this->post->title),
        );
    }

    public function test_the_claimant_gets_the_answer_by_email_in_their_language(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['approve' => ['en', 'accepted'], 'reject' => ['es', 'rechazado']] as $action => [$locale, $expected]) {
            Notification::fake();
            $claim = Claim::factory()->underReview()->create();
            $claim->forceFill(['locale' => $locale])->save();

            $this->actingAs($admin)
                ->put(route("panel.backoffice.claims.{$action}", $claim), ['notes' => "Primera línea\nSegunda línea"])
                ->assertSessionHas('success');

            Notification::assertSentTo(new AnonymousNotifiable, ClaimResolvedNotification::class, function ($n, $channels, $notifiable, $sentLocale) use ($claim, $locale, $expected) {
                app()->setLocale($locale);
                $lines = implode('|', $n->toMail($notifiable)->introLines);

                return $notifiable->routes['mail'] === $claim->email
                    && $sentLocale === $locale
                    && str_contains($lines, $expected)
                    && str_contains($lines, 'Primera línea|Segunda línea');
            });

            // Resolverla otra vez no manda un segundo email
            $this->put(route("panel.backoffice.claims.{$action}", $claim), ['notes' => 'Otra vez'])->assertSessionHas('error');
            Notification::assertSentToTimes(new AnonymousNotifiable, ClaimResolvedNotification::class, 1);
        }
    }

    public function test_verified_user_skips_verification_and_uses_the_account_email(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('claims.store'), $this->payload(['email' => 'otro@example.com']))
            ->assertSessionHas('success');

        $claim = Claim::sole();
        $this->assertSame($user->email, $claim->email);
        $this->assertSame($user->id, $claim->user_id);
        $this->assertSame(ClaimStatus::UnderReview, $claim->status);
        Notification::assertNotSentTo(new AnonymousNotifiable, ClaimVerificationNotification::class);
        $this->assertAdminNotifiedOnce();
    }

    public function test_only_images_of_the_post_gallery_can_be_claimed(): void
    {
        $own = $this->post->addMedia(UploadedFile::fake()->image('own.jpg'))->toMediaCollection('gallery');
        $other = Post::factory()->create()->addMedia(UploadedFile::fake()->image('other.jpg'))->toMediaCollection('gallery');

        $this->post(route('claims.store'), $this->payload(['media' => [$other->id]]))
            ->assertSessionHasErrors('media.0');

        $this->post(route('claims.store'), $this->payload(['media' => [$own->id]]))
            ->assertSessionHasNoErrors();

        $this->assertSame([$own->id], Claim::sole()->media->pluck('id')->all());
    }

    public function test_validation_rejects_bad_proofs_and_short_messages(): void
    {
        $this->post(route('claims.store'), $this->payload([
            'message' => 'Es mío',
            'proofs'  => ['javascript:alert(1)'],
        ]))->assertSessionHasErrors(['message', 'proofs.0']);

        $this->post(route('claims.store'), $this->payload(['proofs' => []]))
            ->assertSessionHasErrors('proofs');

        $this->assertSame(0, Claim::count());
    }

    public function test_an_open_claim_blocks_a_duplicate_for_the_same_email_and_post(): void
    {
        $this->post(route('claims.store'), $this->payload())->assertSessionHasNoErrors();

        $this->post(route('claims.store'), $this->payload())->assertSessionHasErrors('email');

        $this->assertSame(1, Claim::count());
    }

    public function test_invalid_token_does_not_verify(): void
    {
        $this->get(route('claims.verify', str_repeat('x', 64)))
            ->assertRedirect(route('main'))
            ->assertSessionHas('error');
    }

    public function test_without_the_good_faith_statement_it_is_not_sent(): void
    {
        $this->post(route('claims.store'), $this->payload(['good_faith' => null]))->assertSessionHasErrors('good_faith');
        $this->assertSame(0, Claim::count());

        $this->post(route('claims.store'), $this->payload())->assertSessionHasNoErrors();
        $this->assertNotNull(Claim::sole()->good_faith_at);
    }

    public function test_a_work_claim_attaches_its_cover_but_not_the_turtle(): void
    {
        $work = Work::factory()->create();
        $cover = $work->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('cover');

        // Desde la ficha de la obra llega ya elegida
        $this->get(route('claims.create', ['work' => $work->id]))
            ->assertInertia(fn(Assert $page) => $page->where('work.id', $work->id)->where('post', null));

        $this->post(route('claims.store'), $this->payload(['target' => 'work', 'work_id' => $work->id, 'post_id' => null, 'media' => [999]]))
            ->assertSessionHasNoErrors();

        $claim = Claim::sole();
        $this->assertSame(ClaimTarget::Work, $claim->target);
        $this->assertSame($work->id, $claim->work_id);
        $this->assertSame([$cover->id], $claim->media->modelKeys());
        $this->assertCount(0, $claim->posts);

        // Una portada ya sustituida por la tortuga no se adjunta: esa imagen es nuestra
        $other = Work::factory()->create();
        $other->addMedia(public_path(\App\Services\TurtleService::SAFE))->preservingOriginal()
            ->withCustomProperties([Media::REPLACED => ['source' => 'hardcover']])
            ->toMediaCollection('cover');

        $this->post(route('claims.store'), $this->payload(['target' => 'work', 'work_id' => $other->id]))->assertSessionHasNoErrors();
        $this->assertCount(0, Claim::latest('id')->first()->media);

        // La misma obra otra vez, con el mismo email y abierta: duplicada
        $this->post(route('claims.store'), $this->payload(['target' => 'work', 'work_id' => $work->id]))->assertSessionHasErrors('email');

        // Una obra borrada no se puede reclamar
        $other->delete();
        $this->post(route('claims.store'), $this->payload(['target' => 'work', 'work_id' => $other->id, 'email' => 'otra@example.com']))
            ->assertSessionHasErrors('work_id');
    }

    public function test_a_page_claim_must_be_on_this_website(): void
    {
        config(['app.url' => 'https://mizumeblog.es']);

        $this->post(route('claims.store'), $this->payload(['target' => 'url', 'target_url' => 'https://otra-web.com/mizumeblog.es']))
            ->assertSessionHasErrors('target_url');
        $this->post(route('claims.store'), $this->payload(['target' => 'url', 'target_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('target_url');
        $this->post(route('claims.store'), $this->payload(['target' => 'url', 'target_url' => '']))
            ->assertSessionHasErrors('target_url');

        $this->post(route('claims.store'), $this->payload(['target' => 'url', 'target_url' => ' https://MizumeBlog.es/authors/hokusai ']))
            ->assertSessionHasNoErrors();

        $claim = Claim::sole();
        $this->assertSame(ClaimTarget::Url, $claim->target);
        $this->assertSame('https://MizumeBlog.es/authors/hokusai', $claim->target_url);
        $this->assertCount(0, $claim->posts);
    }

    public function test_the_backoffice_shows_what_is_claimed(): void
    {
        $work = Work::factory()->create();
        $this->post(route('claims.store'), $this->payload(['target' => 'work', 'work_id' => $work->id]))->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('panel.backoffice.claims.show', Claim::sole()))
            ->assertInertia(fn(Assert $page) => $page
                ->where('claim.target', 'work')
                ->where('claim.work.id', $work->id)
                ->where('claim.work.deleted', false)
                ->whereNot('claim.good_faith_at', null));
    }
}
