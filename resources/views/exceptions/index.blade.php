@extends('layouts.app')
@section('title', __('app.exceptions.title'))
@section('content')
<x-page-header :title="__('app.exceptions.title')" icon="bi-sliders">
    <span class="badge text-bg-light border fs-6">{{ __('app.exceptions.default_limit', ['max' => $default]) }}</span>
</x-page-header>
<x-help key="exceptions" />
<div class="row g-3">
    @if (auth()->user()->canEdit())
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle"></i> {{ __('app.exceptions.new') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('exceptions.store') }}">
                    @csrf
                    <x-select name="teacher_id" :label="__('app.assignments.teacher')" :options="$teachers->pluck('full_name', 'id')" required placeholder="—" />
                    <x-select name="academic_year_id" :label="__('app.academic_year')" :options="$years->pluck('label', 'id')" required />
                    <x-input name="max_groups" type="number" :label="__('app.exceptions.max_groups')" :value="$default + 1" min="1" max="20" required />
                    <x-input name="reason" type="textarea" :label="__('app.exceptions.reason')" required />
                    <button class="btn btn-primary w-100"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endif
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>{{ __('app.assignments.teacher') }}</th><th>{{ __('app.academic_year') }}</th><th>{{ __('app.exceptions.max_groups') }}</th><th>{{ __('app.exceptions.reason') }}</th><th>{{ __('app.exceptions.approved_by') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($exceptions as $ex)
                        <tr>
                            <td><a href="{{ route('teachers.show', $ex->teacher) }}">{{ $ex->teacher->full_name }}</a></td>
                            <td>{{ $ex->academicYear->label }}</td>
                            <td><span class="badge text-bg-warning fs-6">{{ $ex->max_groups }}</span></td>
                            <td class="small">{{ $ex->reason }}</td>
                            <td class="small">{{ $ex->approver?->name }}<div class="text-muted">{{ $ex->updated_at->format('d/m/Y') }}</div></td>
                            <td>@if (auth()->user()->canEdit())<x-delete-button :action="route('exceptions.destroy', $ex)" />@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">{{ __('app.no_data') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
