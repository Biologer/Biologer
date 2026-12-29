<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Microphotography extends AbstractPhoto
{
    /**
     * Field observations the photo is attached to.
     */
    public function fieldObservations(): BelongsToMany
    {
        return $this->belongsToMany(FieldObservation::class);
    }

    /**
     * Route name prefix used for accessing the photo.
     */
    protected function routePrefix(): string
    {
        return 'microphotographies';
    }

    /**
     * Directory used for storing the photo.
     */
    protected function storageDirectory(): string
    {
        return 'microphotographies';
    }
}
