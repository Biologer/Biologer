<?php

namespace Tests\Feature\Api;

use App\Stage;
use App\Taxon;
use App\User;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\ObservationFactory;
use Tests\TestCase;

final class GetFieldObservationsTest extends TestCase
{
    #[Test]
    public function authenticated_user_can_get_their_field_observations(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $taxon = Taxon::factory()->create(['name' => 'Cerambyx cerdo', 'rank' => 'species']);

        $observation = ObservationFactory::createFieldObservation([
            'taxon_id' => $taxon->id,
            'created_by_id' => $user->id,
        ]);

        $response = $this->get('/api/my/field-observations');

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $observation->id, 'taxon_id' => $taxon->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_filtered_by_taxon_name(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $cerambyxCerdo = Taxon::factory()->create(['name' => 'Cerambyx cerdo', 'rank' => 'species']);
        $cerambyxScopolii = Taxon::factory()->create(['name' => 'Cerambyx scopolii', 'rank' => 'species']);

        $cerambyxCerdoObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxCerdo->id,
            'created_by_id' => $user->id,
        ]);

        ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxScopolii->id,
            'created_by_id' => $user->id,
        ]);

        $response = $this->get('/api/my/field-observations?taxon=Cerambyx+cerdo');

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $cerambyxCerdoObservation->id, 'taxon_id' => $cerambyxCerdo->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_filtered_by_taxon_id(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $cerambyxCerdo = Taxon::factory()->create(['name' => 'Cerambyx cerdo', 'rank' => 'species']);
        $cerambyxScopolii = Taxon::factory()->create(['name' => 'Cerambyx scopolii', 'rank' => 'species']);

        $cerambyxCerdoObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxCerdo->id,
            'created_by_id' => $user->id,
        ]);

        ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxScopolii->id,
            'created_by_id' => $user->id,
        ]);

        $response = $this->get('/api/my/field-observations?taxon=Cerambyx&taxonId='.$cerambyxCerdo->id);

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $cerambyxCerdoObservation->id, 'taxon_id' => $cerambyxCerdo->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_filtered_by_taxon_id_including_descendants(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $cerambyx = Taxon::factory()->create([
            'name' => 'Cerambyx',
            'rank' => 'genus',
        ]);
        $cerambyxCerdo = Taxon::factory()->create([
            'name' => 'Cerambyx cerdo',
            'rank' => 'species',
            'parent_id' => $cerambyx->id,
        ]);
        $cerambyxScopolii = Taxon::factory()->create([
            'name' => 'Cerambyx scopolii',
            'rank' => 'species',
            'parent_id' => $cerambyx->id,
        ]);

        $cerambyxCerdoObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxCerdo->id,
            'created_by_id' => $user->id,
        ]);

        $cerambyxScopoliiObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxScopolii->id,
            'created_by_id' => $user->id,
        ]);

        $response = $this->get('/api/my/field-observations?taxon=Cerambyx&includeChildTaxa=1&taxonId='.$cerambyx->id);

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $cerambyxCerdoObservation->id, 'taxon_id' => $cerambyxCerdo->id],
                ['id' => $cerambyxScopoliiObservation->id, 'taxon_id' => $cerambyxScopolii->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_sorted_by_taxon_name(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $cerambyx = Taxon::factory()->create([
            'name' => 'Cerambyx',
            'rank' => 'genus',
        ]);
        $cerambyxCerdo = Taxon::factory()->create([
            'name' => 'Cerambyx cerdo',
            'rank' => 'species',
            'parent_id' => $cerambyx->id,
        ]);
        $cerambyxScopolii = Taxon::factory()->create([
            'name' => 'Cerambyx scopolii',
            'rank' => 'species',
            'parent_id' => $cerambyx->id,
        ]);

        $abiesAlba = Taxon::factory()->create([
            'name' => 'Abies alba',
            'rank' => 'species',
        ]);

        $cerambyxCerdoObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxCerdo->id,
            'created_by_id' => $user->id,
        ]);

        $cerambyxScopoliiObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => $cerambyxScopolii->id,
            'created_by_id' => $user->id,
        ]);

        $abiesAlbaObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => $abiesAlba->id,
            'created_by_id' => $user->id,
        ]);

        $response = $this->get('/api/my/field-observations?sort_by=taxon_name.asc');

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $abiesAlbaObservation->id, 'taxon_id' => $abiesAlba->id],
                ['id' => $cerambyxCerdoObservation->id, 'taxon_id' => $cerambyxCerdo->id],
                ['id' => $cerambyxScopoliiObservation->id, 'taxon_id' => $cerambyxScopolii->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_filtered_by_life_stage_id(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $matchingStage = Stage::factory()->create();
        $otherStage = Stage::factory()->create();

        $matchingObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => Taxon::factory()->create(['name' => 'Cerambyx cerdo', 'rank' => 'species'])->id,
            'created_by_id' => $user->id,
            'stage_id' => $matchingStage->id,
        ]);

        ObservationFactory::createFieldObservation([
            'taxon_id' => Taxon::factory()->create(['name' => 'Cerambyx scopolii', 'rank' => 'species'])->id,
            'created_by_id' => $user->id,
            'stage_id' => $otherStage->id,
        ]);

        $response = $this->get('/api/my/field-observations?stage='.$matchingStage->id);

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $matchingObservation->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_filtered_by_life_stage_name(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $faker = \Faker\Factory::create();
        $stageName = $faker->unique()->word();
        $otherStageName = $faker->unique()->word();

        $matchingStage = Stage::factory()->create(['name' => $stageName]);
        $otherStage = Stage::factory()->create(['name' => $otherStageName]);

        $matchingObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => Taxon::factory()->create(['name' => 'Cerambyx cerdo', 'rank' => 'species'])->id,
            'created_by_id' => $user->id,
            'stage_id' => $matchingStage->id,
        ]);

        ObservationFactory::createFieldObservation([
            'taxon_id' => Taxon::factory()->create(['name' => 'Cerambyx scopolii', 'rank' => 'species'])->id,
            'created_by_id' => $user->id,
            'stage_id' => $otherStage->id,
        ]);

        $response = $this->get('/api/my/field-observations?stage='.$stageName);

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $matchingObservation->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_filtered_by_mgrs10k(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $matchingObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => Taxon::factory()->create(['name' => 'Cerambyx cerdo', 'rank' => 'species'])->id,
            'created_by_id' => $user->id,
            'mgrs10k' => '34TFT1234',
        ]);

        ObservationFactory::createFieldObservation([
            'taxon_id' => Taxon::factory()->create(['name' => 'Cerambyx scopolii', 'rank' => 'species'])->id,
            'created_by_id' => $user->id,
            'mgrs10k' => '33TWT5678',
        ]);

        $response = $this->get('/api/my/field-observations?mgrs10k=TFT123');

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $matchingObservation->id],
            ],
        ]);
    }

    #[Test]
    public function authenticated_user_can_get_their_field_observations_without_taxon(): void
    {
        Passport::actingAs($user = User::factory()->create());

        $withoutTaxonObservation = ObservationFactory::createFieldObservation([
            'taxon_id' => null,
            'created_by_id' => $user->id,
        ]);

        ObservationFactory::createFieldObservation([
            'taxon_id' => Taxon::factory()->create(['name' => 'Cerambyx cerdo', 'rank' => 'species'])->id,
            'created_by_id' => $user->id,
        ]);

        $response = $this->get('/api/my/field-observations?withoutTaxon=1');

        $response->assertOk();
        $response->assertJson([
            'data' => [
                ['id' => $withoutTaxonObservation->id],
            ],
        ]);
    }
}
