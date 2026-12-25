<?php

namespace Auth;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PassportTokenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ClientRepository::class)
            ->createPersonalAccessGrantClient(
                'Biologer Personal Access Client',
                'users'
            );
    }

    #[Test]
    public function guest_cannot_access_token_routes(): void
    {
        $this->getJson(route('preferences.token'))->assertUnauthorized();
        $this->postJson(route('preferences.token.generate'), ['name' => 'New test access token'])->assertUnauthorized();
        $this->postJson(route('preferences.token.revoke'), ['token_id' => 'randomTokenId'])->assertUnauthorized();
    }

    #[Test]
    public function unverified_user_cannot_generate_or_revoke_token(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->actingAs($user);

        $this->postJson(route('preferences.token.generate'), ['name' => 'New test access token'])->assertForbidden();
        $this->postJson(route('preferences.token.revoke'), ['token_id' => 'randomTokenId'])->assertForbidden();
    }

    #[Test]
    public function verified_user_can_generate_access_token(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);

        $response = $this->postJson(route('preferences.token.generate'), ['name' => 'New test access token']);

        $response->assertOk()
            ->assertJsonStructure(['token', 'id']);

        $this->assertDatabaseHas('oauth_access_tokens', [
            'user_id' => $user->id,
            'revoked' => false,
        ]);
    }

    #[Test]
    public function verified_user_cannot_generate_token_if_already_exists(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);

        $user->createToken('Existing test access token');

        $response = $this->postJson(route('preferences.token.generate'), ['name' => 'Existing test access token']);

        $response->assertBadRequest()
            ->assertJson(['message' => 'You already have a valid token.']);
    }

    #[Test]
    public function verified_user_can_revoke_tokens(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);

        $token = $user->createToken('Existing test access token');

        $response = $this->postJson(route('preferences.token.revoke'), ['token_id' => $token->token->id]);

        $response->assertOk()
            ->assertJson(['message' => 'Token revoked successfully']);

        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $token->token->id,
            'revoked' => true,
        ]);
    }

    #[Test]
    public function verified_user_cannot_revoke_non_existent_token(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);

        $response = $this->postJson(route('preferences.token.revoke'), ['token_id' => 'nonexistentTokenId']);

        $response->assertNotFound()
            ->assertJson(['message' => 'Token not found or already revoked']);
    }

    #[Test]
    public function verified_user_cannot_revoke_already_revoked_token(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);

        $accessToken = $user->createToken('Existing test access token')->token;

        $accessToken->revoke();

        $response = $this->postJson(route('preferences.token.revoke'), ['token_id' => $accessToken->id]);

        $response->assertNotFound()
            ->assertJson(['message' => 'Token not found or already revoked']);
    }

    #[Test]
    public function verified_user_can_generate_token_after_expiration(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $token = $user->createToken('Existing test access token');

        $token->token->forceFill([
            'expires_at' => now()->subDay(),
        ])->save();

        $this->postJson(route('preferences.token.generate'), [
            'name' => 'New test access token',
        ])
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'id',
                'expires_at',
            ]);

        $this->assertDatabaseHas('oauth_access_tokens', [
            'user_id' => $user->id,
            'name' => 'New test access token',
            'revoked' => false,
        ]);
    }

    #[Test]
    public function verified_user_can_generate_token_after_revocation(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $token = $user->createToken('Existing test access token');

        $token->token->revoke();

        $this->postJson(route('preferences.token.generate'), [
            'name' => 'New test access token',
        ])
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'id',
                'expires_at',
            ]);

        $this->assertDatabaseHas('oauth_access_tokens', [
            'user_id' => $user->id,
            'name' => 'New test access token',
            'revoked' => false,
        ]);
    }

    #[Test]
    #[DataProvider('invalidTokenNames')]
    public function user_cannot_generate_token_with_invalid_name(
        mixed $name
    ): void {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $this->postJson(route('preferences.token.generate'), [
            'name' => $name,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseMissing('oauth_access_tokens', [
            'user_id' => $user->id,
        ]);
    }

    public static function invalidTokenNames(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'whitespace' => ['            '],
            'too short' => ['123456789'],
            'too long' => [str_repeat('a', 256)],
            'integer' => [1234567890],
            'array' => [['invalid']],
        ];
    }

    #[Test]
    public function user_cannot_revoke_another_users_token(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $otherUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $token = $otherUser->createToken('Other user access token');

        $this->actingAs($user);

        $this->postJson(route('preferences.token.revoke'), [
            'token_id' => $token->token->id,
        ])
            ->assertNotFound()
            ->assertJson([
                'message' => 'Token not found or already revoked',
            ]);

        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $token->token->id,
            'user_id' => $otherUser->id,
            'revoked' => false,
        ]);
    }

}
