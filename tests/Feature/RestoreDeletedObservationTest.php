<?php

namespace Tests\Feature;

use App\FieldObservation;
use App\Taxon;
use App\TimedCountObservation;
use App\TransectCountObservation;
use App\TransectSection;
use App\User;
use App\ViewGroup;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\ObservationFactory;
use Tests\TestCase;

final class RestoreDeletedObservationTest extends TestCase
{
    private function makeTimedCount(User $creator, ?ViewGroup $group = null): TimedCountObservation
    {
        $group = $group ?? ViewGroup::factory()->create();

        return TimedCountObservation::create([
            'year' => 2026,
            'month' => 12,
            'day' => 23,
            'created_by_id' => $creator->id,
            'observed_by_id' => $creator->id,
            'view_groups_id' => $group->id,
        ]);
    }

    private function makeTransectCount(User $creator, ?ViewGroup $group = null): TransectCountObservation
    {
        $group = $group ?? ViewGroup::factory()->create();

        // created_by_id and view_groups_id are not fillable on these
        // models, so they are assigned explicitly.
        $transectCount = TransectCountObservation::query()->create(['name' => 'Test transect']);
        $transectCount->forceFill(['created_by_id' => $creator->id])->save();

        $section = TransectSection::query()->create([
            'name' => 'Test section',
            'transect_count_observation_id' => $transectCount->id,
        ]);
        $section->forceFill(['created_by_id' => $creator->id])->save();

        // view_groups_id and created_by_id are not fillable on the visit
        // model and view_groups_id is NOT NULL, so the row is inserted
        // through the query builder.
        \Illuminate\Support\Facades\DB::table('transect_visits')->insert([
            'view_groups_id' => $group->id,
            'transect_section_id' => $section->id,
            'created_by_id' => $creator->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $transectCount->refresh();
    }

    #[Test]
    public function admin_can_restore_a_deleted_field_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $this->assertSoftDeleted('field_observations', ['id' => $fieldObservation->id]);

        Passport::actingAs($admin);

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [$fieldObservation->id],
        ]);

        $response->assertOk();

        $this->assertFalse(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function non_admin_cannot_restore_a_deleted_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $user = User::factory()->create();

        Passport::actingAs($user);

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [$fieldObservation->id],
        ]);

        $response->assertForbidden();

        $this->assertTrue(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function curator_can_restore_a_deleted_field_observation_of_curated_taxon(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $taxon = Taxon::factory()->create();
        $taxon->addCurator($curator);

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->observation->taxon()->associate($taxon)->save();
        $fieldObservation->delete();

        Passport::actingAs($curator);

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [$fieldObservation->id],
        ]);

        $response->assertOk();

        $this->assertFalse(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function curator_cannot_restore_a_deleted_field_observation_of_unrelated_taxon(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $curatedTaxon = Taxon::factory()->create();
        $curatedTaxon->addCurator($curator);

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        Passport::actingAs($curator);

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [$fieldObservation->id],
        ]);

        $response->assertForbidden();

        $this->assertTrue(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function curator_of_group_taxa_can_restore_a_deleted_timed_count(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $group = ViewGroup::factory()->create();
        $taxon = Taxon::factory()->create();
        $taxon->curators()->attach($curator);
        $group->taxa()->attach($taxon);

        $timedCount = $this->makeTimedCount(User::factory()->create(), $group);
        $timedCount->delete();

        Passport::actingAs($curator);

        $response = $this->postJson('/api/deleted-observations/timed_count/restore', [
            'ids' => [$timedCount->id],
        ]);

        $response->assertOk();

        $this->assertFalse(
            TimedCountObservation::withTrashed()->find($timedCount->id)->trashed()
        );
    }

    #[Test]
    public function curator_cannot_restore_a_deleted_timed_count_of_unrelated_taxa(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $curatedTaxon = Taxon::factory()->create();
        $curatedTaxon->curators()->attach($curator);

        $timedCount = $this->makeTimedCount(User::factory()->create());
        $timedCount->delete();

        Passport::actingAs($curator);

        $response = $this->postJson('/api/deleted-observations/timed_count/restore', [
            'ids' => [$timedCount->id],
        ]);

        $response->assertForbidden();

        $this->assertTrue(
            TimedCountObservation::withTrashed()->find($timedCount->id)->trashed()
        );
    }

    #[Test]
    public function curator_of_group_taxa_can_restore_a_deleted_transect_count(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $group = ViewGroup::factory()->create();
        $taxon = Taxon::factory()->create();
        $taxon->curators()->attach($curator);
        $group->taxa()->attach($taxon);

        $transectCount = $this->makeTransectCount(User::factory()->create(), $group);
        $transectCount->delete();

        Passport::actingAs($curator);

        $response = $this->postJson('/api/deleted-observations/transect_count/restore', [
            'ids' => [$transectCount->id],
        ]);

        $response->assertOk();

        $this->assertFalse(
            TransectCountObservation::withTrashed()->find($transectCount->id)->trashed()
        );
    }

    #[Test]
    public function curator_cannot_restore_a_deleted_transect_count_of_unrelated_taxa(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $curatedTaxon = Taxon::factory()->create();
        $curatedTaxon->curators()->attach($curator);

        $transectCount = $this->makeTransectCount(User::factory()->create());
        $transectCount->delete();

        Passport::actingAs($curator);

        $response = $this->postJson('/api/deleted-observations/transect_count/restore', [
            'ids' => [$transectCount->id],
        ]);

        $response->assertForbidden();

        $this->assertTrue(
            TransectCountObservation::withTrashed()->find($transectCount->id)->trashed()
        );
    }

    #[Test]
    public function owner_sees_only_own_deleted_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $owner = User::factory()->create();

        $ownFieldObservation = ObservationFactory::createFieldObservation();
        $ownFieldObservation->observation->update(['created_by_id' => $owner->id]);
        $ownFieldObservation->delete();

        $otherFieldObservation = ObservationFactory::createFieldObservation();
        $otherFieldObservation->delete();

        Passport::actingAs($owner);

        $response = $this->getJson('/api/deleted-observations/field_observation');

        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($ownFieldObservation->id));
        $this->assertFalse($ids->contains($otherFieldObservation->id));
    }

    #[Test]
    public function owner_can_restore_own_deleted_field_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $owner = User::factory()->create();

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->observation->update(['created_by_id' => $owner->id]);
        $fieldObservation->delete();

        Passport::actingAs($owner);

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [$fieldObservation->id],
        ]);

        $response->assertOk();

        $this->assertFalse(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function owner_cannot_restore_someone_elses_deleted_field_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        Passport::actingAs(User::factory()->create());

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [$fieldObservation->id],
        ]);

        $response->assertForbidden();

        $this->assertTrue(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function curator_sees_only_deleted_observations_within_their_curatorship(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $curatedTaxon = Taxon::factory()->create();
        $curatedTaxon->addCurator($curator);

        $curatedFieldObservation = ObservationFactory::createFieldObservation();
        $curatedFieldObservation->observation->taxon()->associate($curatedTaxon)->save();
        $curatedFieldObservation->delete();

        $unrelatedTaxon = Taxon::factory()->create();
        $unrelatedFieldObservation = ObservationFactory::createFieldObservation();
        $unrelatedFieldObservation->observation->taxon()->associate($unrelatedTaxon)->save();
        $unrelatedFieldObservation->delete();

        $timedCountOutsideCuratorship = $this->makeTimedCount(User::factory()->create());
        $timedCountOutsideCuratorship->delete();

        Passport::actingAs($curator);

        $response = $this->getJson('/api/deleted-observations/field_observation');

        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($curatedFieldObservation->id));
        $this->assertFalse($ids->contains($unrelatedFieldObservation->id));

        $response = $this->getJson('/api/deleted-observations/timed_count');

        $response->assertOk();

        $timedCountIds = collect($response->json('data'))->pluck('id');

        $this->assertFalse($timedCountIds->contains($timedCountOutsideCuratorship->id));
    }

    #[Test]
    public function admin_sees_all_deleted_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $timedCount = $this->makeTimedCount(User::factory()->create());
        $timedCount->delete();

        Passport::actingAs($admin);

        $response = $this->getJson('/api/deleted-observations/field_observation');

        $response->assertOk();

        $this->assertTrue(
            collect($response->json('data'))->pluck('id')->contains($fieldObservation->id)
        );

        $response = $this->getJson('/api/deleted-observations/timed_count');

        $response->assertOk();

        $this->assertTrue(
            collect($response->json('data'))->pluck('id')->contains($timedCount->id)
        );
    }

    #[Test]
    public function deleting_a_timed_count_soft_deletes_its_field_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $timedCount = $this->makeTimedCount(User::factory()->create());

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->forceFill(['timed_count_id' => $timedCount->id])->save();

        Passport::actingAs($admin);

        $this->deleteJson("/api/timed-count-observations/{$timedCount->id}")->assertNoContent();

        $this->assertTrue(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function deleting_a_timed_count_logs_deletion_of_its_field_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $timedCount = $this->makeTimedCount(User::factory()->create());

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->forceFill(['timed_count_id' => $timedCount->id])->save();

        Passport::actingAs($admin);

        $this->deleteJson("/api/timed-count-observations/{$timedCount->id}")->assertNoContent();

        $descriptions = FieldObservation::withTrashed()
            ->find($fieldObservation->id)
            ->activity
            ->pluck('description');

        $this->assertTrue($descriptions->contains('deleted'));
    }

    #[Test]
    public function restoring_a_timed_count_restores_its_field_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $timedCount = $this->makeTimedCount(User::factory()->create());

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->forceFill(['timed_count_id' => $timedCount->id])->save();

        $timedCount->delete();

        Passport::actingAs($admin);

        $response = $this->postJson('/api/deleted-observations/timed_count/restore', [
            'ids' => [$timedCount->id],
        ]);

        $response->assertOk();

        $this->assertFalse(
            TimedCountObservation::withTrashed()->find($timedCount->id)->trashed()
        );

        $this->assertFalse(
            FieldObservation::withTrashed()->find($fieldObservation->id)->trashed()
        );
    }

    #[Test]
    public function restoring_a_timed_count_logs_restoration_of_its_field_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $timedCount = $this->makeTimedCount(User::factory()->create());

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->forceFill(['timed_count_id' => $timedCount->id])->save();

        $timedCount->delete();

        Passport::actingAs($admin);

        $response = $this->postJson('/api/deleted-observations/timed_count/restore', [
            'ids' => [$timedCount->id],
        ]);

        $response->assertOk();

        $descriptions = FieldObservation::withTrashed()
            ->find($fieldObservation->id)
            ->activity
            ->pluck('description');

        $this->assertTrue($descriptions->contains('restored'));
    }
}
