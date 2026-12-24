<?php

namespace App\Filters\FieldObservation;

class Stage
{
    public function apply($query, $value)
    {
        $stage = is_numeric($value)
            ? \App\Stage::find($value)
            : \App\Stage::findByName($value);

        if (! $stage) {
            return;
        }

        return $query->whereHas('observation', function ($query) use ($stage) {
            return $query->where('stage_id', $stage->id);
        });
    }
}
