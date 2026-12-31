<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\LiteratureObservation;
use App\Services\ObservationDeletionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class LiteratureObservationsBatchDeleteController extends Controller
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
     * Delete multiple literature observations.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function store()
    {
        request()->validate([
            'literature_observation_ids' => [
                'required', 'array', 'min:1',
            ],
            'literature_observation_ids.*' => ['required', 'integer'],
        ]);

        $literatureObservations = LiteratureObservation::whereIn('id', request('literature_observation_ids'))->get();

        abort_if($literatureObservations->count() !== count(request('literature_observation_ids')), 404);

        $literatureObservations->each(function ($literatureObservation) {
            $this->authorize('delete', $literatureObservation);
        });

        $literatureObservations->each(function ($literatureObservation) {
            $this->observationDeletionService->deleteLiteratureObservation(
                $literatureObservation,
                auth()->user()
            );
        });

        return response()->json(null, 204);
    }
}
