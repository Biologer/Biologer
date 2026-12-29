<?php

namespace App\Policies;

use App\TimedCountObservation;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TimedCountObservationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the fieldObservation.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function view(User $user)
    {
        return $user->hasAnyRole(['admin', 'curator']);
    }

    /**
     * Determine whether the user can list the timed count observation.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function list(User $user)
    {
        return $user->hasAnyRole(['admin', 'curator']);
    }

    /**
     * Determine whether the user can create timed count observation.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        return true;
    }

    /**
     * Determine whether the user can update the timed count observation.
     *
     * @param  \App\User  $user
     * @param  \App\TimedCountObservation  $timedCountObservation
     * @return mixed
     */
    public function update(User $user, TimedCountObservation $timedCountObservation)
    {
        return $user->hasRole('admin')
            || $this->isCurator($user, $timedCountObservation)
            || $timedCountObservation->isCreatedBy($user);
    }

    /**
     * Determine whether the user can delete the timed count observation.
     *
     * Owners can delete their own timed counts; curators (editors) can
     * delete timed counts of the taxa they curate; admins can delete
     * anything. Deletions are soft, so they can be restored within the
     * retention period.
     *
     * @param  \App\User  $user
     * @param  \App\TimedCountObservation  $timedCountObservation
     * @return mixed
     */
    public function delete(User $user, TimedCountObservation $timedCountObservation)
    {
        return $timedCountObservation->isCreatedBy($user)
            || $this->isCurator($user, $timedCountObservation)
            || $user->hasRole('admin');
    }

    /**
     * Check if the user is curator for taxa in the view group of the
     * timed count observation.
     *
     * @param  \App\User  $user
     * @param  \App\TimedCountObservation  $timedCountObservation
     * @return bool
     */
    protected function isCurator(User $user, TimedCountObservation $timedCountObservation)
    {
        return $user->hasRole('curator')
            && $timedCountObservation->viewGroup
            && $timedCountObservation->viewGroup->allTaxa()->curatedBy($user)->exists();
    }

}
