@extends('layouts.app')
@section('title', __('app.incidents.title'))
@section('content')
<x-page-header :title="__('app.incidents.title')" icon="bi-exclamation-triangle">
    <a href="{{ route('incidents.index', request()->boolean('blocking') ? [] : ['blocking' => 1]) }}" class="btn {{ request()->boolean('blocking') ? 'btn-danger' : 'btn-outline-danger' }}"><i class="bi bi-slash-circle"></i> {{ __('app.incidents.blocks_renewal') }}</a>
</x-page-header>
<x-help key="incidents" />
<div class="row g-3">
    @if (auth()->user()->canEdit())
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-flag"></i> {{ __('app.incidents.new') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('incidents.store') }}">
                    @csrf
                    <x-select name="teacher_id" :label="__('app.assignments.teacher')" :options="$teachers->pluck('full_name', 'id')" required placeholder="—" />
                    <x-select name="type" :label="__('app.incidents.type')" :options="__('app.incidents.types')" required />
                    <div class="row">
                        <x-input name="occurred_on" type="date" :label="__('app.date')" :value="now()->format('Y-m-d')" required col="col-6 mb-3" />
                        <x-select name="severity" :label="__('app.incidents.severity')" :options="__('app.incidents.severities')" col="col-6 mb-3" />
                    </div>
                    <x-select name="semester_id" :label="__('app.semester')" :options="$semesters->pluck('label', 'id')" :value="\App\Models\Semester::current()?->id" placeholder="—" />
                    <x-input name="description" type="textarea" :label="__('app.incidents.description')" required />
                    <div class="form-check mb-3">
                        <input type="hidden" name="blocks_renewal" value="0">
                        <input class="form-check-input" type="checkbox" name="blocks_renewal" value="1" id="blk">
                        <label class="form-check-label fw-semibold" for="blk">{{ __('app.incidents.blocks_renewal') }}</label>
                        <div class="form-text">{{ __('app.incidents.blocks_hint') }}</div>
                    </div>
                    <button class="btn btn-danger w-100">{{ __('app.save') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endif
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>{{ __('app.date') }}</th><th>{{ __('app.assignments.teacher') }}</th><th>{{ __('app.incidents.type') }}</th><th>{{ __('app.incidents.description') }}</th><th>{{ __('app.incidents.severity') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($incidents as $inc)
                        <tr class="{{ $inc->blocks_renewal ? 'table-danger' : '' }}">
                            <td class="text-nowrap small">{{ $inc->occurred_on->format('d/m/Y') }}<div class="text-muted">{{ $inc->semester?->label }}</div></td>
                            <td><a href="{{ route('teachers.show', $inc->teacher) }}">{{ $inc->teacher->full_name }}</a></td>
                            <td class="small">{{ __('app.incidents.types.'.$inc->type) }}</td>
                            <td class="small">{{ $inc->description }}<div class="text-muted">{{ __('app.incidents.reported_by') }} : {{ $inc->reporter?->name }}</div></td>
                            <td class="small">{{ __('app.incidents.severities.'.$inc->severity) }}@if ($inc->blocks_renewal)<div><span class="badge text-bg-danger">{{ __('app.incidents.blocks_renewal') }}</span></div>@endif</td>
                            <td>@if (auth()->user()->canEdit())<x-delete-button :action="route('incidents.destroy', $inc)" />@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">{{ __('app.no_data') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($incidents->hasPages())<div class="card-footer bg-white">{{ $incidents->links('pagination::bootstrap-5') }}</div>@endif
        </div>
    </div>
</div>
@endsection
