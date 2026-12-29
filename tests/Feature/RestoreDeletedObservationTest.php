<?php

namespace Tests\Feature;

use App\FieldObservation;
use App\User;
use Tests\ObservationFactory;
use Tests\TestCase;

final class RestoreDeletedObservationTest extends TestCase
{
    public function test_admin_can_restore_a_deleted_field_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $this->assertSoftDeleted('field_observations', ['id' => $fieldObservation->id]);

        $response = $this->actingAs($admin)->post(
            "/admin/deleted-observations/field_observation/{$fieldObservation->id}/restore"
        );

        $response->assertRedirect();

        $this->assertFalse(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    public function test_non_admin_cannot_restore_a_deleted_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $response = $this->actingAs(User::factory()->create())->post(
            "/admin/deleted-observations/field_observation/{$fieldObservation->id}/restore"
        );

        $response->assertForbidden();

        $this->assertTrue(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }
}
