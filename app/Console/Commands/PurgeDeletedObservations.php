<?php

namespace App\Console\Commands;

use App\FieldObservation;
use App\LiteratureObservation;
use App\TimedCountObservation;
use App\TransectCountObservation;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PurgeDeletedObservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'observations:purge {--older-than=2 years}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Permanently delete observations that have been soft deleted longer than the retention period.';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $cutoff = Carbon::parse('-'.$this->option('older-than'));

        $this->info("Purging observations that were deleted before {$cutoff->toDateTimeString()}...");

        $fieldObservationsCount = 0;
        $timedCountsCount = 0;
        $transectCountsCount = 0;
        $literatureObservationsCount = 0;

        // Field observations are purged first, so the children of a timed
        // count are already gone when the count itself is forced below.
        // The model hooks cascade to the observation rows, the photos
        // (including the physical files) and the activity log.
        FieldObservation::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->chunkById(100, function ($fieldObservations) use (&$fieldObservationsCount) {
                $fieldObservations->each(function ($fieldObservation) use (&$fieldObservationsCount) {
                    $fieldObservation->forceDelete();
                    $fieldObservationsCount++;
                });
            });

        TimedCountObservation::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->chunkById(100, function ($timedCounts) use (&$timedCountsCount) {
                $timedCounts->each(function ($timedCount) use (&$timedCountsCount) {
                    $timedCount->forceDelete();
                    $timedCountsCount++;
                });
            });

        TransectCountObservation::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->chunkById(100, function ($transectCounts) use (&$transectCountsCount) {
                $transectCounts->each(function ($transectCount) use (&$transectCountsCount) {
                    $transectCount->forceDelete();
                    $transectCountsCount++;
                });
            });

        LiteratureObservation::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->chunkById(100, function ($literatureObservations) use (&$literatureObservationsCount) {
                $literatureObservations->each(function ($literatureObservation) use (&$literatureObservationsCount) {
                    $literatureObservation->forceDelete();
                    $literatureObservationsCount++;
                });
            });

        $this->info(
            "Purged {$fieldObservationsCount} field observations, "
            ."{$timedCountsCount} timed counts and {$transectCountsCount} transect counts "
            ."and {$literatureObservationsCount} literature observations."
        );
    }
}
