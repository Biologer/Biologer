<?php

namespace Tests\Feature\Api;

use App\Role;
use App\Taxon;
use App\User;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UpdateUserCuratedTaxaTest extends TestCase
{
    #[Test]
    public function admin_can_assign_curated_taxa_when_granting_curator_role_in_same_request(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin']));
        $curatorRole = Role::create(['name' => 'curator']);

        $target = User::factory()->create();
        $taxon = Taxon::factory()->create();

        Passport::actingAs($admin);

        $response = $this->putJson("/api/users/{$target->id}", [
            'first_name' => $target->first_name,
            'last_name' => $target->last_name,
            'roles_ids' => [$curatorRole->id],
            'curated_taxa_ids' => [$taxon->id],
        ]);

        $response->assertSuccessful();

        $target->refresh();

        $this->assertTrue($target->hasRole('curator'), 'Target user should have curator role');
        $this->assertTrue(
            $target->curatedTaxa()->where('taxa.id', $taxon->id)->exists(),
            'Target user should be curator of the selected taxon'
        );
    }
}
