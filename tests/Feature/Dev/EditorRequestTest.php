<?php

namespace Tests\Feature;

use App\Enums\EditorRequestStatus;
use App\Enums\UserRole;
use App\Enums\ViolationType;
use App\Models\EditorRequest;
use App\Models\User;
use App\Notifications\EditorRequestReceivedNotification;
use App\Notifications\EditorRequestResolvedNotification;
use App\Services\StrikeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Pedir ser editor (forms.request) y resolverlo en el backoffice. */
class EditorRequestTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'Me gustaría escribir reseñas de novela negra y cómic.';

    private User $reader;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->reader = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
    }

    private function send(string $message = self::MESSAGE)
    {
        return $this->actingAs($this->reader)->from(route('forms.request'))->post(route('forms.request.store'), ['message' => $message]);
    }

    private function resolve(EditorRequest $request, bool $accept, ?string $reply = null)
    {
        return $this->actingAs($this->admin)->put(route('panel.backoffice.requests.resolve', $request), ['accept' => $accept, 'reply' => $reply]);
    }

    private function assertState(string $state): void
    {
        $this->get(route('forms.request'))->assertOk()
            ->assertInertia(fn(Assert $page) => $page->component('forms/request-role')->where('state', $state)->etc());
    }

    public function test_enviar_avisa_a_la_administracion_y_no_se_repite(): void
    {
        $this->assertState('guest');
        $this->post(route('forms.request.store'), ['message' => self::MESSAGE])->assertRedirect(route('login'));

        $this->send('corto')->assertSessionHasErrors('message');
        $this->send()->assertSessionHas('success');
        $this->assertState('pending');
        $this->send()->assertSessionHasErrors('message');

        $this->assertSame(1, EditorRequest::count());
        Notification::assertSentTo(new AnonymousNotifiable, EditorRequestReceivedNotification::class,
            fn($n, $channels, $notifiable) => $notifiable->routes['mail'] === config('mail.claims') && $n->toMail($notifiable)->actionUrl !== null);
    }

    public function test_aceptar_le_hace_editor_y_le_abre_el_taller(): void
    {
        $this->send();
        $this->get(route('panel.workshop'))->assertRedirect(route('forms.request'));

        $request = EditorRequest::sole();
        $this->resolve($request, true)->assertSessionHas('success');

        $this->assertSame(UserRole::Editor, $this->reader->fresh()->role);
        $this->assertSame(EditorRequestStatus::Accepted, $request->fresh()->status);
        Notification::assertSentTo($this->reader, EditorRequestResolvedNotification::class,
            fn($n) => $n->toMail($this->reader)->actionUrl === route('panel.workshop'));

        $this->resolve($request, false, 'Tarde')->assertSessionHas('error');
        $this->assertSame(UserRole::Editor, $this->reader->fresh()->role);

        $this->actingAs($this->reader->fresh())->get(route('panel.workshop'))->assertOk();
        $this->assertState('editor');
    }

    public function test_rechazar_exige_respuesta_y_espera_30_dias(): void
    {
        $this->send();
        $request = EditorRequest::sole();

        $this->resolve($request, false)->assertSessionHasErrors('reply');
        $this->resolve($request, false, 'Comenta un poco más antes.')->assertSessionHas('success');
        $this->assertSame(UserRole::User, $this->reader->fresh()->role);

        $this->send()->assertSessionHasErrors('message');
        $this->assertState('waiting');

        $this->travel(EditorRequest::RETRY_DAYS + 1)->days();
        $this->assertState('open');
        $this->send()->assertSessionHas('success');
    }

    public function test_con_faltas_medias_no_se_puede_y_con_leves_si(): void
    {
        $strikes = app(StrikeService::class);
        $strikes->record($this->reader, ViolationType::RateLimit);
        $this->actingAs($this->reader);
        $this->assertState('open');

        $strikes->record($this->reader, ViolationType::Vandalism);
        $this->assertState('strikes');
        $this->send()->assertSessionHasErrors('message');
    }

    public function test_solo_el_administrador_ve_y_resuelve(): void
    {
        $this->send();
        $request = EditorRequest::sole();

        $this->actingAs(User::factory()->editor()->create());
        $this->get(route('panel.backoffice.requests'))->assertRedirect();
        $this->put(route('panel.backoffice.requests.resolve', $request), ['accept' => true])->assertRedirect(route('forms.request'));
        $this->assertSame(EditorRequestStatus::Pending, $request->fresh()->status);

        $this->actingAs($this->admin)->get(route('panel.backoffice.requests'))->assertInertia(fn(Assert $page) => $page
            ->component('panel/backoffice/requests')
            ->where('counts.requests', 1)
            ->where('paginated.data.0.user.email', $this->reader->email)
            ->where('paginated.data.0.user.strikes_count', 0)
            ->etc());
    }

    public function test_las_resueltas_se_borran_a_los_12_meses(): void
    {
        $this->send();
        $this->resolve(EditorRequest::sole(), false, 'No');

        $this->travel(13)->months();
        $this->artisan('model:prune', ['--model' => [EditorRequest::class]]);
        $this->assertSame(0, EditorRequest::count());
    }
}
