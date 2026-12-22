<?php

namespace Tests\Feature;

use App\Taxon;
use App\ViewGroup;
use Tests\ObservationFactory;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ViewTaxonDetailsTest extends TestCase
{
    #[Test]
    public function can_see_basic_taxon_information(): void
    {
        $taxon = Taxon::factory()->create([
            'name' => 'Cerambyx cerdo',
        ]);

        $response = $this->get("/taxa/{$taxon->id}");
        $response->assertStatus(200);
        $response->assertSee('Cerambyx cerdo');
    }

    #[Test]
    public function genus_page_lists_species_within_it_as_descendants(): void
    {
        $genus = Taxon::factory()->create([
            'name' => 'Cerambyx',
            'rank' => 'genus',
        ]);

        $species = Taxon::factory()->create([
            'name' => 'Cerambyx cerdo',
            'rank' => 'species',
            'parent_id' => $genus->id,
        ]);

        $response = $this->get("/taxa/{$genus->id}");
        $response->assertStatus(200);
        $response->assertSee('Cerambyx cerdo');
    }

    #[Test]
    public function genus_page_shows_species_list_and_find_in_group_buttons_when_in_a_group(): void
    {
        $group = ViewGroup::factory()->create([
            'parent_id' => ViewGroup::factory()->create()->id,
        ]);

        $genus = Taxon::factory()->create([
            'name' => 'Cerambyx',
            'rank' => 'genus',
        ]);

        Taxon::factory()->create([
            'name' => 'Cerambyx cerdo',
            'rank' => 'species',
            'parent_id' => $genus->id,
        ]);

        $group->taxa()->attach($genus);

        $response = $this->get("/taxa/{$genus->id}");

        $response->assertStatus(200);

        // Species list button pointing to the group's species list.
        $response->assertSee(route('groups.species.index', ['group' => $group->id]));

        // Find in group button with the group id.
        $response->assertSee('nz-group-taxa-search-button');
        $response->assertSee(":group=\"{$group->id}\"", false);
    }

    #[Test]
    public function genus_page_without_group_does_not_show_species_list_and_find_in_group_buttons(): void
    {
        $genus = Taxon::factory()->create([
            'name' => 'Cerambyx',
            'rank' => 'genus',
        ]);

        $response = $this->get("/taxa/{$genus->id}");

        $response->assertStatus(200);
        $response->assertDontSee('nz-group-taxa-search-button');
    }

    #[Test]
    public function group_species_list_includes_genera(): void
    {
        $group = ViewGroup::factory()->create([
            'parent_id' => ViewGroup::factory()->create()->id,
        ]);

        $genus = Taxon::factory()->create([
            'name' => 'Cerambyx',
            'rank' => 'genus',
        ]);

        $species = Taxon::factory()->create([
            'name' => 'Cerambyx cerdo',
            'rank' => 'species',
            'parent_id' => $genus->id,
        ]);

        $group->taxa()->attach($genus);

        $response = $this->get("/groups/{$group->id}/species");

        $response->assertStatus(200);
        $response->assertSee('Cerambyx');
        $response->assertSee('Cerambyx cerdo');

        // Genus links to the public taxon page, species to the group species page.
        $response->assertSee(route('taxa.show', $genus));
        $response->assertSee(route('groups.species.show', ['group' => $group->id, 'species' => $species->id]));
    }

    #[Test]
    public function group_species_list_with_only_observed_taxa_includes_genera_with_observations(): void
    {
        $group = ViewGroup::factory()->create([
            'parent_id' => ViewGroup::factory()->create()->id,
            'only_observed_taxa' => true,
        ]);

        $genus = Taxon::factory()->create([
            'name' => 'Cerambyx',
            'rank' => 'genus',
        ]);

        $observedSpecies = Taxon::factory()->create([
            'name' => 'Observed species',
            'rank' => 'species',
            'parent_id' => $genus->id,
        ]);

        $unobservedSpecies = Taxon::factory()->create([
            'name' => 'Unobserved species',
            'rank' => 'species',
            'parent_id' => $genus->id,
        ]);

        ObservationFactory::createFieldObservation(['taxon_id' => $observedSpecies->id]);

        $group->taxa()->attach($genus);

        $response = $this->get("/groups/{$group->id}/species");

        $response->assertStatus(200);
        $response->assertSee('Cerambyx');
        $response->assertSee('Observed species');
        $response->assertDontSee('Unobserved species');
    }
}
