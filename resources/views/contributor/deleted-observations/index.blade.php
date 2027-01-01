@extends('layouts.dashboard', ['title' => __('navigation.deleted_observations')])

@section('content')
    <nz-deleted-observations-list>
        <div class="box">
            <h2 class="subtitle">{{ __('navigation.field_observations') }}</h2>

            <nz-deleted-observations-table
                type="field_observation"
                cache-key="deleted-field-observations"
                list-route="api.deleted-observations.index"
                restore-route="api.deleted-observations.restore"
                activity-route="contributor.deleted-observations.activity"
                view-route="contributor.field-observations.show"
            ></nz-deleted-observations-table>
        </div>

        <div class="box">
            <h2 class="subtitle">{{ __('navigation.timed_count_observations') }}</h2>

            <nz-deleted-observations-table
                type="timed_count"
                cache-key="deleted-timed-count-observations"
                list-route="api.deleted-observations.index"
                restore-route="api.deleted-observations.restore"
                activity-route="contributor.deleted-observations.activity"
                view-route="contributor.timed-count-observations.show"
            ></nz-deleted-observations-table>
        </div>

        <div class="box">
            <h2 class="subtitle">Transect count observations</h2>

            <nz-deleted-observations-table
                type="transect_count"
                cache-key="deleted-transect-count-observations"
                list-route="api.deleted-observations.index"
                restore-route="api.deleted-observations.restore"
                activity-route="contributor.deleted-observations.activity"
                view-route="contributor.transect-count-observations.show"
            ></nz-deleted-observations-table>
        </div>
    </nz-deleted-observations-list>
@endsection

@section('breadcrumbs')
    <div class="breadcrumb" aria-label="breadcrumbs">
        <ul>
            <li><a href="{{ route('contributor.index') }}">{{ __('navigation.dashboard') }}</a></li>
            <li class="is-active"><a>{{ __('navigation.deleted_observations') }}</a></li>
        </ul>
    </div>
@endsection
