<?php

namespace Tests\Feature\Console;

use App\Observation;
use App\TimedCountObservation;
use App\ViewGroup;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\ObservationFactory;
use Tests\TestCase;

final class PurgeDeletedObservationsTest extends TestCase
{
    #[Test]
    public function observations_deleted_longer_ago_than_the_retention_period_are_purged(): void
    {
        $fieldObservation = ObservationFactory::createFieldObservation();
        $observationId = $fieldObservation->observation->id;

        $fieldObservation->delete();
        DB::table('field_observations')
            ->where('id', $fieldObservation->id)
            ->update(['deleted_at' => now()->subYears(3)->toDateTimeString()]);

        $this->artisan('observations:purge')->assertExitCode(0);

        // The row is permanently gone, together with its observation row.
        $this->assertDatabaseMissing('field_observations', ['id' => $fieldObservation->id]);
        $this->assertDatabaseMissing('observations', ['id' => $observationId]);
    }

    #[Test]
    public function observations_deleted_within_the_retention_period_are_kept(): void
    {
        $fieldObservation = ObservationFactory::createFieldObservation();

        $fieldObservation->delete();

        $this->artisan('observations:purge')->assertExitCode(0);

        $this->assertSoftDeleted('field_observations', ['id' => $fieldObservation->id]);
    }

    #[Test]
    public function timed_counts_deleted_longer_ago_than_the_retention_period_are_purged(): void
    {
        $timedCount = TimedCountObservation::create([
            'year' => date('Y'),
            'month' => date('m'),
            'day' => date('d'),
            'view_groups_id' => ViewGroup::factory()->create()->id,
        ]);

        $timedCount->delete();
        DB::table('timed_count_observations')
            ->where('id', $timedCount->id)
            ->update(['deleted_at' => now()->subYears(3)->toDateTimeString()]);

        $this->artisan('observations:purge')->assertExitCode(0);

        $this->assertDatabaseMissing('timed_count_observations', ['id' => $timedCount->id]);
    }

    #[Test]
    public function the_retention_period_can_be_customized(): void
    {
        $fieldObservation = ObservationFactory::createFieldObservation();

        $fieldObservation->delete();
        DB::table('field_observations')
            ->where('id', $fieldObservation->id)
            ->update(['deleted_at' => now()->subDays(10)->toDateTimeString()]);

        // Default retention (2 years) keeps it...
        $this->artisan('observations:purge')->assertExitCode(0);
        $this->assertSoftDeleted('field_observations', ['id' => $fieldObservation->id]);

        // ...but a shorter retention purges it (i.e. GDPR requirement on deleting user acount).
        $this->artisan('observations:purge', ['--older-than' => '7 days'])->assertExitCode(0);
        $this->assertDatabaseMissing('field_observations', ['id' => $fieldObservation->id]);
    }
}
