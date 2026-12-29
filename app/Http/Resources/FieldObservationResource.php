<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FieldObservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        $fieldObservation = parent::toArray($request);

        $fieldObservation['photos'] = PhotoResource::collection($this->observation->photos);
        $fieldObservation['microphotography_photos'] = PhotoResource::collection($this->microphotographyPhotos);
        $fieldObservation['observed_by'] = ObscuredUserResource::make($this->observedBy);
        $fieldObservation['identified_by'] = ObscuredUserResource::make($this->identifiedBy);
        $fieldObservation['activity'] = ActivityResource::collection($this->activity);
        $fieldObservation['deleted'] = $this->trashed();

        return $fieldObservation;
    }
}
