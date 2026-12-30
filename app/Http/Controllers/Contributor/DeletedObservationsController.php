<?php

namespace App\Http\Controllers\Contributor;

use App\FieldObservation;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use App\TimedCountObservation;
use App\TransectCountObservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeletedObservationsController extends Controller
{
    /**
     * Mapping of the deletion request types to the model classes.
     *
     * @var array
     */
    protected $modelClasses = [
        'field_observation' => FieldObservation::class,
        'timed_count' => TimedCountObservation::class,
        'transect_count' => TransectCountObservation::class,
    ];

    /**
     * Display the list of the current user's deleted observations.
     *
     * Soft deleted records remain in the database for the retention
     * period, so users can review and restore them if the deletion was
     * made in error.
     *
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $fieldObservations = FieldObservation::onlyTrashed()
            ->whereHas('observation', function ($query) use ($user) {
                return $query->createdBy($user);
            })
            ->with('observation.taxon')
            ->latest('deleted_at')
            ->paginate(25);

        $timedCountObservations = TimedCountObservation::onlyTrashed()
            ->createdBy($user)
            ->latest('deleted_at')
            ->paginate(25);

        $transectCountObservations = TransectCountObservation::onlyTrashed()
            ->createdBy($user)
            ->latest('deleted_at')
            ->paginate(25);

        return view('contributor.deleted-observations.index', [
            'fieldObservations' => $fieldObservations,
            'timedCountObservations' => $timedCountObservations,
            'transectCountObservations' => $transectCountObservations,
        ]);
    }

    /**
     * Restore one of the current user's deleted observations.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $type
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function restore(Request $request, string $type, int $id)
    {
        // The type and id come from the route, not from the request body, so
        // they are validated against the route parameters.
        Validator::make(
            ['type' => $type, 'id' => $id],
            [
                'type' => ['required', 'in:'.implode(',', array_keys($this->modelClasses))],
                'id' => ['required', 'integer'],
            ]
        )->validate();

        $modelClass = $this->modelClasses[$type];

        $record = $modelClass::onlyTrashed()->findOrFail($id);

        // Users can only restore their own deleted observations.
        abort_unless($record->canBeRestoredBy($request->user()), 403);

        $record->restore();

        activity()->performedOn($record)->causedBy($request->user())->log('restored');

        return back()->withSuccess(__('The observation has been restored.'));
    }

    /**
     * Get the activity log for one of the current user's deleted
     * observations, so that it can be displayed in the activity log
     * modal on the deleted observations page.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $type
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function activity(Request $request, string $type, int $id)
    {
        Validator::make(
            ['type' => $type, 'id' => $id],
            [
                'type' => ['required', 'in:'.implode(',', array_keys($this->modelClasses))],
                'id' => ['required', 'integer'],
            ]
        )->validate();

        $modelClass = $this->modelClasses[$type];

        $record = $modelClass::onlyTrashed()->findOrFail($id);

        // Users can only view the activity log of their own deleted
        // observations.
        abort_unless($record->canBeRestoredBy($request->user()), 403);

        return ActivityResource::collection($record->activity)->response();
    }
}
