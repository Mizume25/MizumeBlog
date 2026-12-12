<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Los emails de cuenta pasan por la tabla jobs y los envía el worker, en el idioma de quien los pidió */
class QueuedAuthMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
    }

    public function test_verification_email_is_queued_and_sent_in_the_request_locale(): void
    {
        $user = User::factory()->unverified()->create();

        app()->setLocale('en');
        $user->sendEmailVerificationNotification();

        $this->assertDatabaseCount('jobs', 1);
        $this->assertCount(0, $this->sentMails());

        $this->runWorker();

        $this->assertCount(1, $this->sentMails());

        $message = $this->sentMails()->first()->getOriginalMessage();
        $this->assertSame('Verify your email address', $message->getSubject());
        $this->assertStringContainsString('Welcome to MizumeBlog!', $message->getHtmlBody());
        $this->assertStringContainsString('Verify Email Address', $message->getHtmlBody());
    }

    public function test_password_reset_email_is_queued_encrypted_and_sent(): void
    {
        $user = User::factory()->create();

        app()->setLocale('en');
        $user->sendPasswordResetNotification('token-secreto');

        $this->assertDatabaseCount('jobs', 1);
        $this->assertStringNotContainsString('token-secreto', DB::table('jobs')->value('payload'));
        $this->assertCount(0, $this->sentMails());

        $this->runWorker();

        $message = $this->sentMails()->sole()->getOriginalMessage();
        $this->assertSame('Reset your password', $message->getSubject());
        $this->assertStringContainsString('token-secreto', $message->getHtmlBody());
        $this->assertStringContainsString('password reset request', $message->getHtmlBody());
        $this->assertStringNotContainsString('MizumeBlog!', $message->getHtmlBody());
    }

    /** El worker arranca con el idioma por defecto, no con el de la petición */
    private function runWorker(): void
    {
        app()->setLocale('es');

        $this->artisan('queue:work', ['--once' => true])->assertSuccessful();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function sentMails()
    {
        return Mail::mailer()->getSymfonyTransport()->messages();
    }
}
