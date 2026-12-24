<?php

namespace Tests\Feature\Api;

use App\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_sends_reset_link_for_existing_user(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $this->postJson('/api/password/forgot', [
            'email' => 'test@example.com',
        ])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    #[Test]
    public function it_returns_400_for_unknown_email(): void
    {
        Notification::fake();

        $this->postJson('/api/password/forgot', [
            'email' => 'unknown@example.com',
        ])->assertStatus(400);

        Notification::assertNothingSent();
    }

    #[Test]
    public function it_returns_validation_error_for_invalid_email(): void
    {
        $this->postJson('/api/password/forgot', [
            'email' => 'not-an-email',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    #[Test]
    public function it_requires_email(): void
    {
        $this->postJson('/api/password/forgot')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }
}
