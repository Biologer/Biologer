<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TransectCountObservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        $transectCountObservation = parent::toArray($request);

        $transectCountObservation['deleted_at'] = $this->deleted_at;

        return $transectCountObservation;
    }
}
