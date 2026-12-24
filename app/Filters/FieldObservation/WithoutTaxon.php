<?php

namespace App\Filters\FieldObservation;

class WithoutTaxon
{
    public function apply($query, $value)
    {
        if (! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
            return $query;
        }

        return $query->whereHas('observation', function ($query) {
            return $query->whereNull('taxon_id');
        });
    }
}
