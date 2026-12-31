<?php

namespace Tests\Feature;

use App\FieldObservation;
use App\LiteratureObservation;
use App\Observation;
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

final class ViewDeletedObservationTest extends TestCase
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
    public function contributor_can_view_their_deleted_field_observation(): void
    {
        $user = User::factory()->create();

        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $user->id,
        ]);
        $fieldObservation->delete();

        $response = $this->actingAs($user)->get(
            "/contributor/field-observations/{$fieldObservation->id}"
        );

        $response->assertOk();

        // The edit button is hidden for deleted observations.
        $response->assertDontSee(
            route('contributor.field-observations.edit', $fieldObservation),
            false
        );
    }

    #[Test]
    public function contributor_cannot_view_another_users_deleted_field_observation(): void
    {
        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $response = $this->actingAs(User::factory()->create())->get(
            "/contributor/field-observations/{$fieldObservation->id}"
        );

        $response->assertForbidden();
    }

    #[Test]
    public function admin_can_view_a_deleted_field_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $response = $this->actingAs($admin)->get(
            "/admin/field-observations/{$fieldObservation->id}"
        );

        $response->assertOk();
    }

    #[Test]
    public function contributor_can_view_their_deleted_timed_count(): void
    {
        $creator = User::factory()->create();

        $timedCount = $this->makeTimedCount($creator);
        $timedCount->delete();

        $response = $this->actingAs($creator)->get(
            "/contributor/timed-count-observations/{$timedCount->id}"
        );

        $response->assertOk();
    }

    #[Test]
    public function field_observations_of_a_deleted_timed_count_can_be_listed(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $timedCount = $this->makeTimedCount(User::factory()->create());

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->forceFill(['timed_count_id' => $timedCount->id])->save();

        // Deleting the timed count cascade soft deletes its field
        // observations.
        $timedCount->delete();

        Passport::actingAs($admin);

        $response = $this->getJson(
            "/api/timed-counts/{$timedCount->id}/field-observations"
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    #[Test]
    public function field_observations_of_a_live_timed_count_are_listed(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $timedCount = $this->makeTimedCount(User::factory()->create());

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->forceFill(['timed_count_id' => $timedCount->id])->save();

        Passport::actingAs($admin);

        $response = $this->getJson(
            "/api/timed-counts/{$timedCount->id}/field-observations"
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    #[Test]
    public function contributor_can_view_their_deleted_transect_count(): void
    {
        $creator = User::factory()->create();

        $transectCount = $this->makeTransectCount($creator);
        $transectCount->delete();

        $response = $this->actingAs($creator)->get(
            "/contributor/transect-count-observations/{$transectCount->id}"
        );

        $response->assertOk();
    }

    #[Test]
    public function contributor_can_fetch_the_activity_log_of_their_deleted_observation(): void
    {
        $user = User::factory()->create();

        $fieldObservation = ObservationFactory::createFieldObservation([
            'created_by_id' => $user->id,
        ]);
        $fieldObservation->delete();

        activity()
            ->performedOn($fieldObservation)
            ->causedBy($user)
            ->log('deleted');

        $response = $this->actingAs($user)->get(
            "/contributor/deleted-observations/field_observation/{$fieldObservation->id}/activity"
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonStructure([
            'data' => [
                [
                    'id',
                    'description',
                    'created_at',
                    'causer' => ['full_name'],
                ],
            ],
        ]);
    }

    #[Test]
    public function contributor_cannot_fetch_the_activity_log_of_another_users_deleted_observation(): void
    {
        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $response = $this->actingAs(User::factory()->create())->get(
            "/contributor/deleted-observations/field_observation/{$fieldObservation->id}/activity"
        );

        $response->assertForbidden();
    }

    #[Test]
    public function admin_can_fetch_the_activity_log_of_any_deleted_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $response = $this->actingAs($admin)->get(
            "/admin/deleted-observations/field_observation/{$fieldObservation->id}/activity"
        );

        $response->assertOk();
    }

    #[Test]
    public function curator_can_fetch_the_activity_log_of_a_deleted_observation_of_curated_taxon(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $taxon = Taxon::factory()->create();
        $taxon->addCurator($curator);

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->observation->taxon()->associate($taxon)->save();
        $fieldObservation->delete();

        $response = $this->actingAs($curator)->get(
            "/admin/deleted-observations/field_observation/{$fieldObservation->id}/activity"
        );

        $response->assertOk();
    }

    #[Test]
    public function curator_cannot_fetch_the_activity_log_of_a_deleted_observation_of_unrelated_taxon(): void
    {
        $this->seed('RolesTableSeeder');

        $curator = User::factory()->create()->assignRoles('curator');
        $curatedTaxon = Taxon::factory()->create();
        $curatedTaxon->addCurator($curator);

        $fieldObservation = ObservationFactory::createFieldObservation();
        $fieldObservation->delete();

        $response = $this->actingAs($curator)->get(
            "/admin/deleted-observations/field_observation/{$fieldObservation->id}/activity"
        );

        $response->assertForbidden();
    }

    #[Test]
    public function contributor_deleted_observations_page_renders_the_tables(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/contributor/deleted-observations');

        $response->assertOk();
        $response->assertSee('nz-deleted-observations-table');
        $response->assertSee('api.deleted-observations.index');
        $response->assertSee('contributor.deleted-observations.activity');
    }

    #[Test]
    public function admin_deleted_observations_page_renders_the_tables(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $response = $this->actingAs($admin)->get('/admin/deleted-observations');

        $response->assertOk();
        $response->assertSee('nz-deleted-observations-table');
        $response->assertSee('api.deleted-observations.index');
        $response->assertSee('admin.deleted-observations.activity');
    }

    #[Test]
    public function admin_can_bulk_restore_multiple_deleted_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $first = ObservationFactory::createFieldObservation();
        $first->delete();

        $second = ObservationFactory::createFieldObservation();
        $second->delete();

        Passport::actingAs($admin);

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [$first->id, $second->id],
        ]);

        $response->assertOk();
        $response->assertJsonCount(2, 'data');

        $this->assertFalse(
            FieldObservation::withTrashed()->find($first->id)->trashed()
        );
        $this->assertFalse(
            FieldObservation::withTrashed()->find($second->id)->trashed()
        );
    }

    #[Test]
    public function restore_rejects_unknown_ids(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        Passport::actingAs($admin);

        $response = $this->postJson('/api/deleted-observations/field_observation/restore', [
            'ids' => [12345],
        ]);

        $response->assertNotFound();
    }

    #[Test]
    public function deleted_field_observations_can_be_sorted_by_taxon_name(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $firstTaxon = Taxon::factory()->create(['name' => 'Aaa taxon']);
        $secondTaxon = Taxon::factory()->create(['name' => 'Zzz taxon']);

        $first = ObservationFactory::createFieldObservation();
        $first->observation->taxon()->associate($secondTaxon)->save();
        $first->delete();

        $second = ObservationFactory::createFieldObservation();
        $second->observation->taxon()->associate($firstTaxon)->save();
        $second->delete();

        Passport::actingAs($admin);

        $response = $this->getJson('/api/deleted-observations/field_observation?sort_by=taxon_name.asc');

        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertSame(
            [$second->id, $first->id],
            $ids->values()->all()
        );
    }

    #[Test]
    public function deleted_observations_cannot_be_listed_by_an_invalid_type(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        Passport::actingAs($admin);

        $response = $this->getJson('/api/deleted-observations/publication');

        $response->assertNotFound();
    }

    #[Test]
    public function admin_can_list_deleted_literature_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $literatureObservation = LiteratureObservation::factory()->create();
        $literatureObservation->delete();

        Passport::actingAs($admin);

        $response = $this->getJson('/api/deleted-observations/literature_observation');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        $this->assertEquals(
            $literatureObservation->id,
            $response->json('data.0.id')
        );
    }

    #[Test]
    public function contributor_cannot_see_deleted_literature_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $user = User::factory()->create();

        $literatureObservation = LiteratureObservation::factory()->create();
        $literatureObservation->delete();

        Passport::actingAs($user);

        $response = $this->getJson('/api/deleted-observations/literature_observation');

        $response->assertOk();
        $response->assertJsonCount(0, 'data');
    }

    #[Test]
    public function admin_can_restore_a_deleted_literature_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $literatureObservation = LiteratureObservation::factory()->create();
        $literatureObservation->delete();

        Passport::actingAs($admin);

        $response = $this->postJson('/api/deleted-observations/literature_observation/restore', [
            'ids' => [$literatureObservation->id],
        ]);

        $response->assertOk();

        $this->assertFalse(
            LiteratureObservation::withTrashed()->find($literatureObservation->id)->trashed()
        );

        $descriptions = LiteratureObservation::withTrashed()
            ->find($literatureObservation->id)
            ->activity
            ->pluck('description');

        $this->assertTrue($descriptions->contains('restored'));
    }

    #[Test]
    public function contributor_cannot_restore_a_deleted_literature_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $user = User::factory()->create();

        $literatureObservation = LiteratureObservation::factory()->create();
        $literatureObservation->delete();

        Passport::actingAs($user);

        $response = $this->postJson('/api/deleted-observations/literature_observation/restore', [
            'ids' => [$literatureObservation->id],
        ]);

        $response->assertForbidden();

        $this->assertTrue(
            LiteratureObservation::withTrashed()->find($literatureObservation->id)->trashed()
        );
    }

    #[Test]
    public function admin_can_view_a_deleted_literature_observation(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');

        $literatureObservation = LiteratureObservation::factory()->create();
        $literatureObservation->observation()->save(Observation::factory()->make());
        $literatureObservation->delete();

        $response = $this->actingAs($admin)->get(
            "/admin/literature-observations/{$literatureObservation->id}"
        );

        $response->assertOk();

        // The edit button is hidden for deleted observations.
        $response->assertDontSee(
            route('admin.literature-observations.edit', $literatureObservation),
            false
        );
    }
}
