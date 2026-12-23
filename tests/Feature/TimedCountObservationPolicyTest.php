<?php

namespace Tests\Feature;

use App\Policies\TimedCountObservationPolicy;
use App\Taxon;
use App\TimedCountObservation;
use App\User;
use App\ViewGroup;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TimedCountObservationPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed('RolesTableSeeder');

        Notification::fake();
    }

    private function makeObservation(User $creator, ViewGroup $group): TimedCountObservation
    {
        return TimedCountObservation::create([
            'year' => 2026,
            'month' => 12,
            'day' => 23,
            'created_by_id' => $creator->id,
            'observed_by_id' => $creator->id,
            'view_groups_id' => $group->id,
        ]);
    }

    #[Test]
    public function owner_can_update(): void
    {
        $owner = User::factory()->create();
        $group = ViewGroup::factory()->create(['parent_id' => ViewGroup::factory()->create()->id]);
        $observation = $this->makeObservation($owner, $group);

        $policy = new TimedCountObservationPolicy();
        $this->assertTrue($policy->update($owner, $observation));
    }

    #[Test]
    public function admin_can_update(): void
    {
        $admin = User::factory()->create()->assignRoles('admin');
        $group = ViewGroup::factory()->create(['parent_id' => ViewGroup::factory()->create()->id]);
        $observation = $this->makeObservation(User::factory()->create(), $group);

        $policy = new TimedCountObservationPolicy();
        $this->assertTrue($policy->update($admin, $observation));
    }

    #[Test]
    public function unrelated_non_curator_cannot_update(): void
    {
        $user = User::factory()->create();
        $group = ViewGroup::factory()->create(['parent_id' => ViewGroup::factory()->create()->id]);
        $observation = $this->makeObservation(User::factory()->create(), $group);

        $policy = new TimedCountObservationPolicy();
        $this->assertFalse($policy->update($user, $observation));
    }

    #[Test]
    public function curator_of_taxa_in_group_can_update(): void
    {
        $curator = User::factory()->create()->assignRoles('curator');
        $group = ViewGroup::factory()->create(['parent_id' => ViewGroup::factory()->create()->id]);
        $taxon = Taxon::factory()->create();
        $taxon->curators()->attach($curator);
        $group->taxa()->attach($taxon);
        $observation = $this->makeObservation(User::factory()->create(), $group);

        $policy = new TimedCountObservationPolicy();
        $this->assertTrue($policy->update($curator, $observation));
    }

    #[Test]
    public function curator_of_unrelated_taxon_cannot_update(): void
    {
        $curator = User::factory()->create()->assignRoles('curator');
        $group = ViewGroup::factory()->create(['parent_id' => ViewGroup::factory()->create()->id]);
        $otherTaxon = Taxon::factory()->create();
        $otherTaxon->curators()->attach($curator);
        $observation = $this->makeObservation(User::factory()->create(), $group);

        $policy = new TimedCountObservationPolicy();
        $this->assertFalse($policy->update($curator, $observation));
    }

    #[Test]
    public function put_endpoint_does_not_return_500_for_owner(): void
    {
        $owner = User::factory()->create();
        $group = ViewGroup::factory()->create(['parent_id' => ViewGroup::factory()->create()->id]);
        $observation = $this->makeObservation($owner, $group);

        Passport::actingAs($owner);

        $response = $this->putJson("/api/timed-count-observations/{$observation->id}", []);

        $this->assertNotEquals(500, $response->status());
    }

    #[Test]
    public function put_endpoint_returns_403_for_unrelated_user(): void
    {
        $user = User::factory()->create();
        $group = ViewGroup::factory()->create(['parent_id' => ViewGroup::factory()->create()->id]);
        $observation = $this->makeObservation(User::factory()->create(), $group);

        Passport::actingAs($user);

        $response = $this->putJson("/api/timed-count-observations/{$observation->id}", []);

        $response->assertStatus(403);
    }
}
