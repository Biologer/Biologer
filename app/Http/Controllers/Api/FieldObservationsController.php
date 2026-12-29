<?php

namespace App\Http\Controllers\Api;

use App\FieldObservation;
use App\Http\Requests\StoreFieldObservation;
use App\Http\Requests\UpdateFieldObservation;
use App\Http\Resources\FieldObservationResource;
use App\Services\ObservationDeletionService;
use Illuminate\Http\Request;

class FieldObservationsController
{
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
     * Get field observations.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public function index(Request $request)
    {
        $result = FieldObservation::with([
             'observation.taxon', 'observation.photos', 'activity.causer',
             'observation.types.translations', 'observedBy', 'identifiedBy',
             'microphotographyPhotos',
        ])->filter($request)->isFieldObservation()->orderBy('id')->paginate($request->get('per_page', 15));

        return FieldObservationResource::collection($result);
    }

    /**
     * Add new field observation.
     *
     * @param  \App\Http\Requests\StoreFieldObservation  $form
     * @return \App\Http\Resources\FieldObservationResource
     */
    public function store(StoreFieldObservation $form)
    {
        return new FieldObservationResource($form->store());
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\FieldObservation  $fieldObservation
     * @return \App\Http\Resources\FieldObservationResource
     */
    public function show(FieldObservation $fieldObservation)
    {
        return new FieldObservationResource($fieldObservation);
    }

    /**
     * Update field observation.
     *
     * @param  \App\FieldObservation  $fieldObservation
     * @param  \App\Http\Requests\UpdateFieldObservation  $form
     * @return \App\Http\Resources\FieldObservationResource
     */
    public function update(FieldObservation $fieldObservation, UpdateFieldObservation $form)
    {
        return new FieldObservationResource($form->save($fieldObservation));
    }

    /**
     * Delete field observation.
     *
     * The observation is soft deleted, so it remains in the database for
     * the retention period and the deletion propagates to the clients
     * through the regular sync.
     *
     * @param  \App\FieldObservation  $fieldObservation
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(FieldObservation $fieldObservation)
    {
        $this->observationDeletionService->deleteFieldObservation(
            $fieldObservation,
            auth()->user()
        );

        return response()->json(null, 204);
    }
}
