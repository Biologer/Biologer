<?php

namespace App\Services;

use App\FieldObservation;
use App\LiteratureObservation;
use App\Notifications\ObservationDeleted;
use App\TimedCountObservation;
use App\TransectCountObservation;
use App\User;

class ObservationDeletionService
{
    /**
     * Soft delete a field observation and notify its owner when the
     * deletion was performed by someone else.
     *
     * @param  \App\FieldObservation  $fieldObservation
     * @param  \App\User  $actor
     * @return void
     */
    public function deleteFieldObservation(FieldObservation $fieldObservation, User $actor)
    {
        $fieldObservation->delete();

        activity()->performedOn($fieldObservation)->causedBy($actor)->log('deleted');

        $this->notifyOwner(
            optional($fieldObservation->observation)->creator,
            $fieldObservation,
            'field_observation',
            $actor
        );
    }

    /**
     * Soft delete a timed count observation and notify its owner when the
     * deletion was performed by someone else.
     *
     * @param  \App\TimedCountObservation  $timedCountObservation
     * @param  \App\User  $actor
     * @return void
     */
    public function deleteTimedCountObservation(TimedCountObservation $timedCountObservation, User $actor)
    {
        $timedCountObservation->fieldObservations->each(function ($fieldObservation) use ($actor) {
            activity()->performedOn($fieldObservation)->causedBy($actor)->log('deleted');
        });

        $timedCountObservation->delete();

        activity()->performedOn($timedCountObservation)->causedBy($actor)->log('deleted');

        $this->notifyOwner($timedCountObservation->creator, $timedCountObservation, 'timed_count', $actor);
    }

    /**
     * Soft delete a literature observation and log the deletion.
     *
     * Literature observations have no individual owner, so there is no
     * one to notify about the deletion; the activity log records it.
     *
     * @param  \App\LiteratureObservation  $literatureObservation
     * @param  \App\User  $actor
     * @return void
     */
    public function deleteLiteratureObservation(LiteratureObservation $literatureObservation, User $actor)
    {
        $literatureObservation->delete();

        activity()->performedOn($literatureObservation)->causedBy($actor)->log('deleted');
    }

    /**
     * Soft delete a transect count observation and notify its owner when the
     * deletion was performed by someone else.
     *
     * @param  \App\TransectCountObservation  $transectCountObservation
     * @param  \App\User  $actor
     * @return void
     */
    public function deleteTransectCountObservation(TransectCountObservation $transectCountObservation, User $actor)
    {
        $transectCountObservation->delete();

        activity()->performedOn($transectCountObservation)->causedBy($actor)->log('deleted');

        $this->notifyOwner($transectCountObservation->creator, $transectCountObservation, 'transect_count', $actor);
    }

    /**
     * Notify the owner that their record has been deleted, unless the owner
     * themself performed the deletion.
     *
     * @param  \App\User|null  $owner
     * @param  \Illuminate\Database\Eloquent\Model  $record
     * @param  string  $type
     * @param  \App\User  $actor
     * @return void
     */
    protected function notifyOwner($owner, $record, string $type, User $actor)
    {
        if (! $owner || $owner->is($actor)) {
            return;
        }

        $owner->notify(new ObservationDeleted($record, $type, $actor));
    }
}
