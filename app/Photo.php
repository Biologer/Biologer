<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Photo extends AbstractPhoto
{
    /**
     * Observations the photo is attached to.
     */
    public function observations(): BelongsToMany
    {
        return $this->belongsToMany(Observation::class);
    }

    /**
     * Route name prefix used for accessing the photo.
     */
    protected function routePrefix(): string
    {
        return 'photos';
    }

    /**
     * Directory used for storing the photo.
     */
    protected function storageDirectory(): string
    {
        return 'photos';
    }
}
