<?php

namespace Tests\Feature\Api;

use App\ImageLicense;
use App\License;
use App\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Passport\ClientRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected $passwordClient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->passwordClient = app(ClientRepository::class)
            ->createPasswordGrantClient(
                name: 'Test client',
                provider: 'users',
                confidential: true,
            );
    }

    #[Test]
    public function can_register_user_through_api(): void
    {
        Event::fake();

        $response = $this->postJson('/api/register', [
            'client_id' => $this->passwordClient->id,
            'client_secret' => $this->passwordClient->plainSecret,
            'first_name' => 'Tester',
            'last_name' => 'Testerson',
            'data_license' => License::CC_BY_NC_SA,
            'image_license' => ImageLicense::CC_BY_NC_SA,
            'email' => 'test@example.com',
            'password' => 'supersecret',
        ])->assertOk();

        $this->assertNotNull($user = User::firstWhere(['email' => 'test@example.com']));

        $profileResponse = $this->getJson('/api/my/profile', [
            'Authorization' => "Bearer {$response->json('access_token')}",
        ]);

        $this->assertEquals('test@example.com', $profileResponse->json('data.email'));
        $this->assertEquals('Tester', $profileResponse->json('data.first_name'));
        $this->assertEquals('Testerson', $profileResponse->json('data.last_name'));
        $this->assertEquals($user->id, $profileResponse->json('data.id'));

        Event::assertDispatched(Registered::class, function ($event) use ($user) {
            return $event->user->is($user);
        });
    }

    #[Test]
    public function needs_valid_client_secret(): void
    {
        $this->postJson('/api/register', [
            'client_id' => $this->passwordClient->id,
            'client_secret' => 'invalid',
            'first_name' => 'Tester',
            'last_name' => 'Testerson',
            'data_license' => License::CC_BY_NC_SA,
            'image_license' => ImageLicense::CC_BY_NC_SA,
            'email' => 'test@example.com',
            'password' => 'supersecret',
        ])->assertJsonValidationErrors('client_secret');

        $this->assertFalse(User::where('email', 'test@example.com')->exists());
    }

    #[Test]
    public function signature_is_not_checked_if_client_is_not_valid(): void
    {
        $this->postJson('/api/register', [
            'client_id' => 'invalid',
            'client_secret' => 'invalid',
            'first_name' => 'Tester',
            'last_name' => 'Testerson',
            'data_license' => License::CC_BY_NC_SA,
            'image_license' => ImageLicense::CC_BY_NC_SA,
            'email' => 'test@example.com',
            'password' => 'supersecret',
        ])->assertJsonValidationErrors('client_id')->assertJsonMissingValidationErrors('client_secret');

        $this->assertFalse(User::where('email', 'test@example.com')->exists());
    }

    #[Test]
    public function cannot_use_client_that_is_not_password_client(): void
    {
        $client = app(ClientRepository::class)
            ->createAuthorizationCodeGrantClient(
                name: 'Test client',
                redirectUris: [url('/')],
                confidential: true,
            );

        $this->postJson('/api/register', [
            'client_id' => $client->id,
            'client_secret' => $client->plainSecret,
            'first_name' => 'Tester',
            'last_name' => 'Testerson',
            'data_license' => License::CC_BY_NC_SA,
            'image_license' => ImageLicense::CC_BY_NC_SA,
            'email' => 'test@example.com',
            'password' => 'supersecret',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('client_id')
            ->assertJsonMissingValidationErrors('client_secret');

        $this->assertFalse(
            User::where('email', 'test@example.com')->exists()
        );
    }
}
