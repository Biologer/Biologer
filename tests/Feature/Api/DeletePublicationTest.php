<?php

namespace Tests\Feature\Api;

use App\LiteratureObservation;
use App\Publication;
use App\User;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class DeletePublicationTest extends TestCase
{
    #[Test]
    public function admin_can_delete_a_publication_without_linked_literature_observations(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $publication = Publication::factory()->create();

        $response = $this->deleteJson("/api/publications/{$publication->id}");

        $response->assertNoContent();

        $this->assertNull(Publication::find($publication->id));
    }

    #[Test]
    public function publication_with_linked_literature_observations_cannot_be_deleted(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $publication = Publication::factory()->create();
        LiteratureObservation::factory()->create(['publication_id' => $publication->id]);

        $response = $this->deleteJson("/api/publications/{$publication->id}");

        $response->assertStatus(409);

        $this->assertNotNull(Publication::find($publication->id));
        $this->assertEquals(1, LiteratureObservation::where('publication_id', $publication->id)->count());
    }

    #[Test]
    public function publication_with_soft_deleted_linked_literature_observations_cannot_be_deleted(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $publication = Publication::factory()->create();

        $literatureObservation = LiteratureObservation::factory()->create(['publication_id' => $publication->id]);
        $literatureObservation->delete();

        $response = $this->deleteJson("/api/publications/{$publication->id}");

        $response->assertStatus(409);

        $this->assertNotNull(Publication::find($publication->id));
    }

    #[Test]
    public function publication_cited_by_literature_observations_cannot_be_deleted(): void
    {
        $this->seed('RolesTableSeeder');

        $admin = User::factory()->create()->assignRoles('admin');
        Passport::actingAs($admin);

        $publication = Publication::factory()->create();
        LiteratureObservation::factory()->create([
            'is_original_data' => false,
            'cited_publication_id' => $publication->id,
        ]);

        $response = $this->deleteJson("/api/publications/{$publication->id}");

        $response->assertStatus(409);

        $this->assertNotNull(Publication::find($publication->id));
    }
}
