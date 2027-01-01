@extends('layouts.dashboard', ['title' => __('navigation.deleted_observations')])

@section('content')
    <nz-deleted-observations-list>
        <div class="box">
            <h2 class="subtitle">{{ __('navigation.all_field_observations') }}</h2>

            <nz-deleted-observations-table
                type="field_observation"
                cache-key="deleted-field-observations"
                list-route="api.deleted-observations.index"
                restore-route="api.deleted-observations.restore"
                activity-route="admin.deleted-observations.activity"
                @role(['admin'])
                view-route="admin.field-observations.show"
                @endrole
            ></nz-deleted-observations-table>
        </div>

        <div class="box">
            <h2 class="subtitle">{{ __('navigation.all_timed_count_observations') }}</h2>

            <nz-deleted-observations-table
                type="timed_count"
                cache-key="deleted-timed-count-observations"
                list-route="api.deleted-observations.index"
                restore-route="api.deleted-observations.restore"
                activity-route="admin.deleted-observations.activity"
                @role(['admin'])
                view-route="admin.timed-count-observations.show"
                @endrole
            ></nz-deleted-observations-table>
        </div>

        <div class="box">
            <h2 class="subtitle">Transect count observations</h2>

            <nz-deleted-observations-table
                type="transect_count"
                cache-key="deleted-transect-count-observations"
                list-route="api.deleted-observations.index"
                restore-route="api.deleted-observations.restore"
                activity-route="admin.deleted-observations.activity"
            ></nz-deleted-observations-table>
        </div>

        <div class="box">
            <h2 class="subtitle">{{ __('navigation.literature_observations') }}</h2>

            <nz-deleted-observations-table
                type="literature_observation"
                cache-key="deleted-literature-observations"
                list-route="api.deleted-observations.index"
                restore-route="api.deleted-observations.restore"
                activity-route="admin.deleted-observations.activity"
                view-route="admin.literature-observations.show"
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