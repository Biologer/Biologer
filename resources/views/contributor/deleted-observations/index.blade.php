@extends('layouts.dashboard', ['title' => __('navigation.deleted_observations')])

@section('content')
    <div class="box">
        <h2 class="subtitle">{{ __('navigation.field_observations') }}</h2>

        <table class="table is-fullwidth">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('labels.field_observations.taxon') }}</th>
                    <th>{{ __('labels.deleted_at') }}</th>
                    <th class="has-text-right"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($fieldObservations as $fieldObservation)
                    <tr>
                        <td>{{ $fieldObservation->id }}</td>
                        <td>{{ optional(optional($fieldObservation->observation)->taxon)->name ?? '-' }}</td>
                        <td>{{ $fieldObservation->deleted_at }}</td>
                        <td class="has-text-right">
                            <div class="is-flex items-center is-justify-content-flex-end">
                                <a
                                    href="{{ route('contributor.field-observations.show', $fieldObservation) }}"
                                    class="mr-2"
                                    title="{{ __('buttons.view') }}"
                                >
                                    @include('components.icon', ['icon' => 'eye'])
                                </a>

                                <nz-observation-activity-log-button
                                    type="field_observation"
                                    url="{{ route('contributor.deleted-observations.activity', ['field_observation', $fieldObservation->id]) }}"
                                    class="mr-2"
                                ></nz-observation-activity-log-button>

                                <form action="{{ route('contributor.deleted-observations.restore', ['field_observation', $fieldObservation->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="button is-small is-primary" title="{{ __('buttons.restore') }}">
                                        @include('components.icon', ['icon' => 'undo'])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">{{ __('No data...') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $fieldObservations->links() }}
    </div>

    <div class="box">
        <h2 class="subtitle">{{ __('navigation.timed_count_observations') }}</h2>

        <table class="table is-fullwidth">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('labels.deleted_at') }}</th>
                    <th class="has-text-right"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($timedCountObservations as $timedCountObservation)
                    <tr>
                        <td>{{ $timedCountObservation->id }}</td>
                        <td>{{ $timedCountObservation->deleted_at }}</td>
                        <td class="has-text-right">
                            <div class="is-flex items-center is-justify-content-flex-end">
                                <a
                                    href="{{ route('contributor.timed-count-observations.show', $timedCountObservation) }}"
                                    class="mr-2"
                                    title="{{ __('buttons.view') }}"
                                >
                                    @include('components.icon', ['icon' => 'eye'])
                                </a>

                                <nz-observation-activity-log-button
                                    type="timed_count"
                                    url="{{ route('contributor.deleted-observations.activity', ['timed_count', $timedCountObservation->id]) }}"
                                    class="mr-2"
                                ></nz-observation-activity-log-button>

                                <form action="{{ route('contributor.deleted-observations.restore', ['timed_count', $timedCountObservation->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="button is-small is-primary" title="{{ __('buttons.restore') }}">
                                        @include('components.icon', ['icon' => 'undo'])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">{{ __('No data...') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $timedCountObservations->links() }}
    </div>

    <div class="box">
        <h2 class="subtitle">Transect count observations</h2>

        <table class="table is-fullwidth">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('labels.deleted_at') }}</th>
                    <th class="has-text-right"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transectCountObservations as $transectCountObservation)
                    <tr>
                        <td>{{ $transectCountObservation->id }}</td>
                        <td>{{ $transectCountObservation->deleted_at }}</td>
                        <td class="has-text-right">
                            <div class="is-flex items-center is-justify-content-flex-end">
                                <a
                                    href="{{ route('contributor.transect-count-observations.show', $transectCountObservation) }}"
                                    class="mr-2"
                                    title="{{ __('buttons.view') }}"
                                >
                                    @include('components.icon', ['icon' => 'eye'])
                                </a>

                                <nz-observation-activity-log-button
                                    type="transect_count"
                                    url="{{ route('contributor.deleted-observations.activity', ['transect_count', $transectCountObservation->id]) }}"
                                    class="mr-2"
                                ></nz-observation-activity-log-button>

                                <form action="{{ route('contributor.deleted-observations.restore', ['transect_count', $transectCountObservation->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="button is-small is-primary" title="{{ __('buttons.restore') }}">
                                        @include('components.icon', ['icon' => 'undo'])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">{{ __('No data...') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $transectCountObservations->links() }}
    </div>
@endsection

@section('breadcrumbs')
    <div class="breadcrumb" aria-label="breadcrumbs">
        <ul>
            <li><a href="{{ route('contributor.index') }}">{{ __('navigation.dashboard') }}</a></li>
            <li class="is-active"><a>{{ __('navigation.deleted_observations') }}</a></li>
        </ul>
    </div>
@endsection