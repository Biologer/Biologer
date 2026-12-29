<?php

namespace App\Http\Controllers\Admin;

use App\FieldObservation;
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
    ];

    /**
     * Display the list of deleted observations.
     *
     * Deleted records remain in the database for the retention period,
     * so administrators can review and restore them if the deletion was
     * made in error.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $fieldObservations = FieldObservation::onlyTrashed()
            ->with('observation.taxon')
            ->latest('deleted_at')
            ->paginate(25);

        $timedCountObservations = TimedCountObservation::onlyTrashed()
            ->with('creator')
            ->latest('deleted_at')
            ->paginate(25);

        $transectCountObservations = TransectCountObservation::onlyTrashed()
            ->with('creator')
            ->latest('deleted_at')
            ->paginate(25);

        return view('admin.deleted-observations.index', [
            'fieldObservations' => $fieldObservations,
            'timedCountObservations' => $timedCountObservations,
            'transectCountObservations' => $transectCountObservations,
        ]);
    }

    /**
     * Restore a deleted observation.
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
        $record->restore();

        activity()->performedOn($record)->causedBy($request->user())->log('restored');

        return back()->withSuccess(__('The observation has been restored.'));
    }
}
