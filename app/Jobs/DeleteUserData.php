<?php

namespace App\Jobs;

use App\Export;
use App\FieldObservation;
use App\Import;
use App\Observation;
use App\TimedCountObservation;
use App\TransectCountObservation;
use App\TransectVisit;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class DeleteUserData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var \App\User
     */
    protected $user;

    /**
     * @var bool
     */
    protected $deleteObservations = false;

    /**
     * Create a new job instance.
     *
     * @param  \App\User  $user
     * @param  bool  $deleteObservations
     * @return void
     */
    public function __construct(User $user, $deleteObservations)
    {
        $this->user = $user;
        $this->deleteObservations = $deleteObservations;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $user = $this->user;

        Export::where('user_id', $user->id)->each(function ($export) {
            $export->delete();
        });

        Import::where('user_id', $user->id)->each(function ($import) {
            $import->delete();
        });

        if ($this->deleteObservations) {
            // All deletions below are forced (permanent), because a GDPR
            // erasure request must actually remove the data. The model hooks
            // cascade on a forced delete: field observations take their
            // observation rows, photos (including the physical files), the
            // activity log and the microphotography photos with them; timed
            // counts force delete their child field observations one by one.
            FieldObservation::withTrashed()->with('observation')->whereHas('observation', function ($q) use ($user) {
                $q->where('created_by_id', $user->id);
            })->each(function ($fieldObservation) {
                $fieldObservation->forceDelete();
            });

            TimedCountObservation::withTrashed()->where('created_by_id', $user->id)->each(function ($timedCount) {
                $timedCount->forceDelete();
            });

            TransectCountObservation::withTrashed()->where('created_by_id', $user->id)->each(function ($transectCount) {
                $transectCount->forceDelete();
            });

            // Transect visits are deleted permanently; their hook force
            // deletes the child field observations.
            TransectVisit::where('created_by_id', $user->id)->each(function ($transectVisit) {
                $transectVisit->delete();
            });

            // Any remaining observations created by the user that are not
            // attached to a field observation (cascades to photos and files).
            Observation::where('created_by_id', $user->id)->each(function ($observation) {
                $observation->delete();
            });
        }

        // Activity log entries caused by the user, as the user's name appears
        // in the logged properties.
        Activity::where('causer_type', User::class)
            ->where('causer_id', $user->id)
            ->delete();

        // Notifications sent to the user.
        DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->delete();

        DB::table('pending_notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->delete();

        $user->forceDelete();
    }
}
