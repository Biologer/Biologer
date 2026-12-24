<?php

namespace App\Policies;

use App\MicrophotographyPhoto;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MicrophotographyPhotoPolicy
{
    use HandlesAuthorization;

    /**
     * Owner or curator in charge of taxon of the observation the photo belongs to.
     *
     * @param  \App\User  $user
     * @param  \App\MicrophotographyPhoto  $photo
     * @return bool
     */
    public function viewOriginal(User $user, MicrophotographyPhoto $photo)
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $fieldObservations = $photo->fieldObservations;

        if ($fieldObservations->contains(function ($fieldObservation) use ($user) {
            return $fieldObservation->isCreatedBy($user);
        })) {
            return true;
        }

        if ($user->hasRole('curator')) {
            return $fieldObservations->contains(function ($fieldObservation) use ($user) {
                $taxon = optional($fieldObservation->observation)->taxon;

                return $taxon && $taxon->isCuratedBy($user);
            });
        }

        return false;
    }
}
