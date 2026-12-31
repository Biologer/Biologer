<?php

namespace App\Http\Controllers\Admin;

use App\FieldObservation;
use App\Http\Resources\ActivityResource;
use App\LiteratureObservation;
use App\TimedCountObservation;
use App\TransectCountObservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeletedObservationsController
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
        'literature_observation' => LiteratureObservation::class,
    ];

    /**
     * Display the list of deleted observations.
     *
     * Deleted records remain in the database for the retention period,
     * so administrators can review and restore them if the deletion was
     * made in error. Curators only see and restore observations of the
     * taxa they curate, consistent with the rest of the app; admins see
     * everything.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        return view('admin.deleted-observations.index');
    }

    /**
     * Get the activity log for a deleted observation, so that it can be
     * displayed in the activity log modal on the deleted observations
     * page.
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

        // Curators can only view the activity log of observations within
        // their curatorship, admins can view any.
        abort_unless($record->canBeRestoredBy($request->user()), 403);

        return ActivityResource::collection($record->activity)->response();
    }
}
