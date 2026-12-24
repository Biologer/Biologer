<?php

namespace App;

use Illuminate\Support\Facades\URL;

class MicrophotographyPhoto extends Photo
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'microphotography_photos';

    /**
     * Field observations the photo is attached to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function fieldObservations()
    {
        return $this->belongsToMany(
            FieldObservation::class,
            'microphotography_photo',
            'microphotography_photo_id',
            'field_observation_id'
        );
    }

    /**
     * Accessor for url.
     *
     * @return string
     */
    public function getUrlAttribute()
    {
        return route('microphotography-photos.file', $this);
    }

    /**
     * Public URL for viewing on the site.
     *
     * @return string|null
     */
    public function getPublicUrlAttribute()
    {
        if (! $this->isVisibleToPublic()) {
            return;
        }

        return URL::signedRoute('microphotography-photos.public', [
            'photo' => $this,
            'v' => $this->updated_at->timestamp,
        ]);
    }

    /**
     * Get final path of the image.
     *
     * @param  string|null  $filename
     * @return string
     */
    public function finalPath($filename = null)
    {
        return 'microphotography_photos/'.$this->id.'/'.($filename ?? $this->filename());
    }
}
