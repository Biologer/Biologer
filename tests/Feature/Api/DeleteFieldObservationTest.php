<?php

namespace Tests\Feature\Api;

use App\Notifications\ObservationDeleted;
use App\User;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\ObservationFactory;
use Tests\TestCase;

final class DeleteFieldObservationTest extends TestCase
{
    #[Test]
    public function guest_cannot_delete_observation(): void
    {
        $fieldObservation = ObservationFactory::createFieldObservation();

        $response = $this->deleteJson("/api/field-observations/{$fieldObservation->id}");

        $response->assertUnauthorized();
        $this->assertDatabaseHas('field_observations', [
            'id' => $fieldObservation->id,
            'deleted_at' => null,
        ]);
    }

    #[Test]
    public function unauthorized_user_cannot_delete_observation(): void
    {
        $fieldObservation = ObservationFactory::createFieldObservation();

        Passport::actingAs(User::factory()->create());
        $response = $this->deleteJson("/api/field-observations/{$fieldObservation->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('field_observations', [
            'id' => $fieldObservation->id,
            'deleted_at' => null,
        ]);
    }

    #[Test]
    public function owner_can_delete_their_observation_and_it_is_soft_deleted(): void
    {
        $owner = User::factory()->create();
        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $owner->id,
        ]);

        Passport::actingAs($owner);
        $response = $this->deleteJson("/api/field-observations/{$fieldObservation->id}");

        $response->assertStatus(204);

        // The row remains in the database for the retention period.
        $this->assertSoftDeleted('field_observations', ['id' => $fieldObservation->id]);
        $this->assertDatabaseCount('field_observations', 1);
    }

    #[Test]
    public function owner_is_not_notified_when_they_delete_their_own_observation(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $owner->id,
        ]);

        Passport::actingAs($owner);
        $this->deleteJson("/api/field-observations/{$fieldObservation->id}");

        Notification::assertNothingSent();
    }

    #[Test]
    public function owner_is_notified_when_admin_deletes_their_observation(): void
    {
        $this->seed('RolesTableSeeder');

        Notification::fake();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $admin->assignRoles('admin');

        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $owner->id,
        ]);

        Passport::actingAs($admin);
        $response = $this->deleteJson("/api/field-observations/{$fieldObservation->id}");

        $response->assertStatus(204);
        Notification::assertSentTo($owner, ObservationDeleted::class);
    }

    #[Test]
    public function deleted_observation_is_included_in_the_sync_when_requested(): void
    {
        $owner = User::factory()->create();
        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $owner->id,
        ]);

        $fieldObservation->delete();

        // The app asks for the trashed records, so it learns about the
        // deletions and can remove them from the local database.
        Passport::actingAs($owner);
        $response = $this->getJson('/api/my/field-observations?trashed=1');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $fieldObservation->id]);
        $this->assertNotNull($response->json('data.0.deleted_at'));
    }

    #[Test]
    public function deleted_observation_is_not_listed_for_the_web_interface(): void
    {
        $owner = User::factory()->create();
        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $owner->id,
        ]);

        $fieldObservation->delete();

        // The web interface does not ask for the trashed records.
        Passport::actingAs($owner);
        $response = $this->getJson('/api/my/field-observations');

        $response->assertOk();
        $response->assertJsonCount(0, 'data');
    }

    #[Test]
    public function restoring_a_deleted_observation_makes_it_active_again(): void
    {
        $owner = User::factory()->create();
        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $owner->id,
        ]);

        $fieldObservation->delete();
        $fieldObservation->restore();

        $this->assertDatabaseHas('field_observations', [
            'id' => $fieldObservation->id,
            'deleted_at' => null,
        ]);
    }
}
