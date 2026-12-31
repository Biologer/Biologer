<?php

namespace App\Http\Controllers\Api;

use App\FieldObservation;
use App\Http\Controllers\Controller;
use App\Http\Resources\FieldObservationResource;
use App\Http\Resources\LiteratureObservationResource;
use App\Http\Resources\TimedCountObservationResource;
use App\Http\Resources\TransectCountObservationResource;
use App\LiteratureObservation;
use App\TimedCountObservation;
use App\TransectCountObservation;
use Illuminate\Http\Request;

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
        'literature_observation' => LiteratureObservation::class,
    ];

    /**
     * Mapping of the deletion request types to the API resources.
     *
     * @var array
     */
    protected $resources = [
        'field_observation' => FieldObservationResource::class,
        'timed_count' => TimedCountObservationResource::class,
        'transect_count' => TransectCountObservationResource::class,
        'literature_observation' => LiteratureObservationResource::class,
    ];

    /**
     * List the deleted observations of the given type, scoped to the
     * current user: admins see everything, curators see their own
     * observations and the observations within their curatorship, and
     * contributors see only their own.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $type
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public function index(Request $request, string $type)
    {
        $modelClass = $this->validateType($type);

        $user = $request->user();

        $query = $modelClass::onlyTrashed()
            ->filter($request)
            ->latest('deleted_at')
            ->when(! $user->hasRole('admin'), function ($query) use ($user, $type) {
                // Literature observations have no individual owner
                if ($type === 'literature_observation') {
                    return $query->whereRaw('1 = 0');
                }

                return $query->where(function ($query) use ($user, $type) {
                    if ($type === 'field_observation') {
                        $query->whereHas('observation', function ($observation) use ($user) {
                            return $observation->createdBy($user);
                        });
                    } else {
                        $query->createdBy($user);
                    }

                    if ($user->hasRole('curator')) {
                        $query->orWhere(function ($query) use ($user) {
                            $query->restorableByCurator($user);
                        });
                    }
                });
            })
            ->with($this->eagerLoads($type))
            ->paginate(min($request->input('per_page', 15), 250));

        return $this->resources[$type]::collection($query);
    }

    /**
     * Get the relations to eager load for the given type.
     *
     * @param  string  $type
     * @return array
     */
    protected function eagerLoads(string $type): array
    {
        return match ($type) {
            'field_observation' => ['observation.taxon', 'observation.creator'],
            'timed_count' => ['creator', 'viewGroup.translations'],
            'literature_observation' => ['observation.taxon', 'activity.causer'],
            default => ['creator'],
        };
    }

    /**
     * Restore multiple deleted observations of the given type. Records
     * that the current user cannot restore are rejected.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $type
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public function restore(Request $request, string $type)
    {
        $modelClass = $this->validateType($type);

        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
        ]);

        $user = $request->user();

        $records = $modelClass::onlyTrashed()->whereIn('id', $request->input('ids'))->get();

        // Every record must exist and be restorable by the current user.
        abort_if($records->count() !== count($request->input('ids')), 404);

        abort_if($records->contains(function ($record) use ($user) {
            return ! $record->canBeRestoredBy($user);
        }), 403);

        $records->each(function ($record) use ($user) {
            $record->restore();

            activity()->performedOn($record)->causedBy($user)->log('restored');
        });

        return $this->resources[$type]::collection($records);
    }

    /**
     * Validate the deletion request type and get its model class.
     *
     * @param  string  $type
     * @return string
     */
    protected function validateType(string $type): string
    {
        abort_unless(array_key_exists($type, $this->modelClasses), 404);

        return $this->modelClasses[$type];
    }
}
