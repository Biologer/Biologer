<?php

namespace App\Http\Controllers\Api;

use App\FieldObservation;
use App\Http\Requests\StoreTimedCountObservation;
use App\Http\Requests\UpdateTimedCountObservation;
use App\Http\Resources\FieldObservationResource;
use App\Http\Resources\TimedCountObservationResource;
use App\Services\ObservationDeletionService;
use App\TimedCountObservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TimedCountObservationsController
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
     * Get timed count observations.
     *
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function index(Request $request)
    {
        $result = TimedCountObservation::with([
            'fieldObservations', 'viewGroup', 'activity.causer',
        ])->filter($request)->orderBy('id')->paginate($request->get('per_page', 15));

        return TimedCountObservationResource::collection($result);
    }

    /**
     * Add new timed count observation.
     *
     * @param StoreTimedCountObservation $form
     * @return TimedCountObservationResource
     */
    public function store(StoreTimedCountObservation $form)
    {
        return new TimedCountObservationResource($form->store());
    }

    /**
     * Display the specified resource.
     *
     * @param TimedCountObservation $timedCountObservation
     * @param Request $request
     * @return TimedCountObservationResource
     */
    public function show(TimedCountObservation $timedCountObservation, Request $request)
    {
        abort_unless($timedCountObservation->isCreatedBy($request->user()), 403);

        return new TimedCountObservationResource($timedCountObservation);
    }

    /**
     * Update timed count observation.
     *
     * @param TimedCountObservation $timedCountObservation
     * @param UpdateTimedCountObservation $form
     * @return TimedCountObservationResource
     */
    public function update(TimedCountObservation $timedCountObservation, UpdateTimedCountObservation $form)
    {
        return new TimedCountObservationResource($form->save($timedCountObservation));
    }

    /**
     * Delete timed count observation.
     *
     * The timed count is soft deleted, so it remains in the database for
     * the retention period and the deletion propagates to the clients
     * through the regular sync.
     *
     * @param TimedCountObservation $timedCountObservation
     * @return JsonResponse
     */
    public function destroy(TimedCountObservation $timedCountObservation)
    {
        $this->observationDeletionService->deleteTimedCountObservation(
            $timedCountObservation,
            auth()->user()
        );

        return response()->json(null, 204);
    }

    /**
     * Get field observations for a specific timed count observation.
     *
     * @param Request $request
     * @param TimedCountObservation $timedCountObservation
     * @return AnonymousResourceCollection
     */
    public function fieldObservations(Request $request, TimedCountObservation $timedCountObservation)
    {
        $query = FieldObservation::with([
            'observation.taxon', 'observation.photos', 'activity.causer',
            'observation.types.translations', 'observedBy', 'identifiedBy',
        ])
            ->filter($request)
            ->isTimedCount($timedCountObservation);

        if ($timedCountObservation->trashed()) {
            $query->withTrashed();
        }

        $result = $query->orderBy('id')
            ->paginate($request->get('per_page', 15));

        return FieldObservationResource::collection($result);
    }
}
