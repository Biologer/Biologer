<?php

namespace Tests\Feature\Api;

use App\FieldObservation;
use App\LiteratureObservation;
use App\Taxon;
use App\User;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\ObservationFactory;
use Tests\TestCase;

final class BatchDeletingObservationsTest extends TestCase
{
    #[Test]
    public function admin_can_batch_delete_field_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $fieldObservations = ObservationFactory::createManyFieldObservations(3);
        $ids = $fieldObservations->pluck('id')->all();

        $response = $this->postJson('/api/field-observations/batch-delete', [
            'field_observation_ids' => $ids,
        ]);

        $response->assertNoContent();

        FieldObservation::withTrashed()->whereIn('id', $ids)->get()->each(function ($fieldObservation) {
            $this->assertTrue($fieldObservation->trashed());
            $this->assertTrue($fieldObservation->activity->pluck('description')->contains('deleted'));
        });
    }

    #[Test]
    public function owner_can_batch_delete_own_field_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $owner = User::factory()->create();
        Passport::actingAs($owner);

        $fieldObservations = ObservationFactory::createManyFieldObservations(
            2,
            ['created_by_id' => $owner->id]
        );
        $ids = $fieldObservations->pluck('id')->all();

        $response = $this->postJson('/api/field-observations/batch-delete', [
            'field_observation_ids' => $ids,
        ]);

        $response->assertNoContent();

        FieldObservation::withTrashed()->whereIn('id', $ids)->get()->each(function ($fieldObservation) {
            $this->assertTrue($fieldObservation->trashed());
        });
    }

    #[Test]
    public function curator_can_batch_delete_field_observations_of_curated_taxon(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $taxon = Taxon::factory()->create();
        $taxon->curators()->attach($curator);

        Passport::actingAs($curator);

        $fieldObservations = ObservationFactory::createManyFieldObservations(
            2,
            ['taxon_id' => $taxon->id]
        );
        $ids = $fieldObservations->pluck('id')->all();

        $response = $this->postJson('/api/field-observations/batch-delete', [
            'field_observation_ids' => $ids,
        ]);

        $response->assertNoContent();

        FieldObservation::withTrashed()->whereIn('id', $ids)->get()->each(function ($fieldObservation) {
            $this->assertTrue($fieldObservation->trashed());
        });
    }

    #[Test]
    public function user_cannot_batch_delete_someone_elses_field_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $user = User::factory()->create();
        Passport::actingAs($user);

        $fieldObservations = ObservationFactory::createManyFieldObservations(2);
        $ids = $fieldObservations->pluck('id')->all();

        $response = $this->postJson('/api/field-observations/batch-delete', [
            'field_observation_ids' => $ids,
        ]);

        $response->assertForbidden();

        FieldObservation::withTrashed()->whereIn('id', $ids)->get()->each(function ($fieldObservation) {
            $this->assertFalse($fieldObservation->trashed());
        });
    }

    #[Test]
    public function batch_delete_rejects_unknown_ids(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $fieldObservation = ObservationFactory::createFieldObservation();

        $response = $this->postJson('/api/field-observations/batch-delete', [
            'field_observation_ids' => [$fieldObservation->id, 12345],
        ]);

        $response->assertNotFound();

        $this->assertFalse(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function batch_delete_requires_ids(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $response = $this->postJson('/api/field-observations/batch-delete', []);

        $response->assertStatus(422);
    }

    #[Test]
    public function admin_can_batch_delete_literature_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $literatureObservations = LiteratureObservation::factory()->count(3)->create();
        $ids = $literatureObservations->pluck('id')->all();

        $response = $this->postJson('/api/literature-observations/batch-delete', [
            'literature_observation_ids' => $ids,
        ]);

        $response->assertNoContent();

        // The deletion is soft, so the records can be restored.
        $this->assertEquals(3, LiteratureObservation::onlyTrashed()->whereIn('id', $ids)->count());
        $this->assertEquals(0, LiteratureObservation::whereIn('id', $ids)->count());
    }

    #[Test]
    public function curator_can_batch_delete_literature_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        Passport::actingAs($curator);

        $literatureObservations = LiteratureObservation::factory()->count(2)->create();
        $ids = $literatureObservations->pluck('id')->all();

        $response = $this->postJson('/api/literature-observations/batch-delete', [
            'literature_observation_ids' => $ids,
        ]);

        $response->assertNoContent();

        $this->assertEquals(2, LiteratureObservation::onlyTrashed()->whereIn('id', $ids)->count());
        $this->assertEquals(0, LiteratureObservation::whereIn('id', $ids)->count());
    }

    #[Test]
    public function regular_user_cannot_batch_delete_literature_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $user = User::factory()->create();
        Passport::actingAs($user);

        $literatureObservations = LiteratureObservation::factory()->count(2)->create();
        $ids = $literatureObservations->pluck('id')->all();

        $response = $this->postJson('/api/literature-observations/batch-delete', [
            'literature_observation_ids' => $ids,
        ]);

        $response->assertForbidden();

        $this->assertEquals(2, LiteratureObservation::whereIn('id', $ids)->count());
    }
}
