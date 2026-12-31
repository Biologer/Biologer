<?php

namespace App\Http\Controllers\Api;

use App\FieldObservation;
use App\Services\ObservationDeletionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class FieldObservationsBatchDeleteController
{
    use AuthorizesRequests;

    /**
     * @var \App\Services\ObservationDeletionService
     */
    protected $observationDeletionService;

    /**
     * Create a new controller instance.
     *
     * @param  \App\Services\ObservationDeletionService  $observationDeletionService
     * @return void
     */
    public function __construct(ObservationDeletionService $observationDeletionService)
    {
        $this->observationDeletionService = $observationDeletionService;
    }

    /**
     * Soft delete multiple field observations.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function store()
    {
        request()->validate([
            'field_observation_ids' => [
                'required', 'array', 'min:1',
            ],
            'field_observation_ids.*' => ['required', 'integer'],
        ]);

        $fieldObservations = FieldObservation::with('observation.creator')
            ->whereIn('id', request('field_observation_ids'))
            ->get();

        abort_if($fieldObservations->count() !== count(request('field_observation_ids')), 404);

        $fieldObservations->each(function ($fieldObservation) {
            $this->authorize('delete', $fieldObservation);
        });

        $fieldObservations->each(function ($fieldObservation) {
            $this->observationDeletionService->deleteFieldObservation(
                $fieldObservation,
                auth()->user()
            );
        });

        return response()->json(null, 204);
    }
}
