<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SavePublication;
use App\Http\Resources\PublicationResource;
use App\LiteratureObservation;
use App\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicationsController
{
    public function index(Request $request)
    {
        return PublicationResource::collection(Publication::filter($request)->paginate($request->per_page ?? 15));
    }

    public function store(SavePublication $request)
    {
        return new PublicationResource($request->save(new Publication()));
    }

    public function update(SavePublication $request, Publication $publication)
    {
        return new PublicationResource($request->save($publication));
    }

    public function destroy(Publication $publication)
    {
        // A publication cannot be deleted while any literature observation
        // (active or soft deleted) is still linked to it
        abort_if(
            LiteratureObservation::withTrashed()->connectedToPublication($publication)->exists(),
            409,
            __('The publication cannot be deleted while literature observations are linked to it.')
        );

        return DB::transaction(function () use ($publication) {
            $publication->delete();

            return response()->noContent();
        });
    }
}
