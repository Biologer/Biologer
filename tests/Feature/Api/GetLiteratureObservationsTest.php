<?php

namespace Tests\Feature\Api;

use App\LiteratureObservation;
use App\LiteratureObservationIdentificationValidity;
use App\Observation;
use App\Publication;
use App\Stage;
use App\Taxon;
use App\User;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class GetLiteratureObservationsTest extends TestCase
{
    #[Test]
    public function can_view_literature_observation_details(): void
    {
        $literatureObservation = $this->createLiteratureObservation();

        $this->seed('RolesTableSeeder');

        Passport::actingAs(User::factory()->create()->assignRoles('admin'));
        $response = $this->getJson("/api/literature-observations/{$literatureObservation->id}");

        $response->assertSuccessful();
        $this->customAssertArraySubset([
            'id' => $literatureObservation->id,
            'original_date' => 'May 12 1990',
            'original_locality' => 'Gledić Mountains',
            'original_elevation' => '300-500m',
            'original_coordinates' => '20°22\'44",43°21\'35"',
            'original_identification' => 'Testudo hermanii',
            'original_identification_validity' => LiteratureObservationIdentificationValidity::VALID,
            'taxon_id' => $literatureObservation->observation->taxon_id,
            'year' => 1990,
            'month' => 5,
            'day' => 12,
            'publication_id' => $literatureObservation->publication_id,
            'is_original_data' => true,
            'cited_publication_id' => null,
            'latitude' => 21.123123,
            'longitude' => 43.123123,
            'location' => 'Gledić Mountains',
            'accuracy' => 10,
            'elevation' => 370,
            'minimum_elevation' => 350,
            'maximum_elevation' => 400,
            'georeferenced_by' => 'Pera Detlić',
            'georeferenced_date' => now()->toDateString(),
        ], $response->json('data'));
    }

    #[Test]
    public function can_list_literature_observations(): void
    {
        $literatureObservation = $this->createLiteratureObservation();

        $this->seed('RolesTableSeeder');

        Passport::actingAs(User::factory()->create()->assignRoles('admin'));
        $response = $this->getJson('/api/literature-observations');

        $response->assertSuccessful();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals(1, $response->json('meta.total'));
    }

    #[Test]
    public function can_filter_literature_observations_by_life_stage(): void
    {
        $this->seed('RolesTableSeeder');

        Passport::actingAs(User::factory()->create()->assignRoles('admin'));

        $matchingStage = Stage::factory()->create();
        $otherStage = Stage::factory()->create();

        $matchingObservation = $this->createLiteratureObservation();
        $matchingObservation->observation()->update(['stage_id' => $matchingStage->id]);

        $otherObservation = $this->createLiteratureObservation();
        $otherObservation->observation()->update(['stage_id' => $otherStage->id]);

        $response = $this->getJson('/api/literature-observations?stage='.$matchingStage->id);

        $response->assertSuccessful();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($matchingObservation->id, $response->json('data.0.id'));
    }

    #[Test]
    public function can_filter_literature_observations_by_mgrs10k(): void
    {
        $this->seed('RolesTableSeeder');

        Passport::actingAs(User::factory()->create()->assignRoles('admin'));

        $matchingObservation = $this->createLiteratureObservation();
        $matchingObservation->observation()->update(['mgrs10k' => '34TEP96']);

        $otherObservation = $this->createLiteratureObservation();
        $otherObservation->observation()->update(['mgrs10k' => '33TWT5678']);

        $response = $this->getJson('/api/literature-observations?mgrs10k=TEP96');

        $response->assertSuccessful();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($matchingObservation->id, $response->json('data.0.id'));
    }

    protected function createLiteratureObservation()
    {
        $literatureObservation = LiteratureObservation::factory()->create([
            'original_date' => 'May 12 1990',
            'original_locality' => 'Gledić Mountains',
            'original_elevation' => '300-500m',
            'original_coordinates' => '20°22\'44",43°21\'35"',
            'original_identification_validity' => LiteratureObservationIdentificationValidity::VALID,
            'publication_id' => Publication::factory()->create()->id,
            'is_original_data' => true,
            'cited_publication_id' => null,
            'minimum_elevation' => 350,
            'maximum_elevation' => 400,
            'georeferenced_by' => 'Pera Detlić',
            'georeferenced_date' => now()->toDateString(),
        ]);

        $literatureObservation->observation()->save(Observation::factory()->make([
            'original_identification' => 'Testudo hermanii',
            'taxon_id' => Taxon::factory()->create()->id,
            'year' => 1990,
            'month' => 5,
            'day' => 12,
            'latitude' => 21.123123,
            'longitude' => 43.123123,
            'location' => 'Gledić Mountains',
            'accuracy' => 10,
            'elevation' => 370,
            'created_by_id' => User::factory()->create()->id,
        ]));

        return $literatureObservation;
    }
}
