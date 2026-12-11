<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Post;
use App\Models\User;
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

        // El enlace del email la pasa a revisión, y solo sirve una vez
        $this->get(route('claims.verify', $claim->verification_token))->assertSessionHas('success');
        $this->assertSame(ClaimStatus::UnderReview, $claim->fresh()->status);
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
        Notification::assertNothingSent();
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
}
