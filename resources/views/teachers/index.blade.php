@extends('layouts.app')
@section('title', __('app.teachers.title'))
@section('content')
<x-page-header :title="__('app.teachers.title')" icon="bi-person-badge" step="7">
    <a href="{{ route('teachers.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('app.teachers.new') }}</a>
</x-page-header>
<x-help key="teachers" />
<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">{{ __('app.search') }}</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('app.teachers.full_name') }}, {{ __('app.teachers.matricule') }}, {{ __('app.teachers.speciality') }}…">
        </div>
        <x-select name="department_id" :label="__('app.programs.department')" :options="$departments->pluck('name', 'id')" :value="request('department_id')" :placeholder="__('app.all')" col="col-md-3" />
        <x-select name="status" :label="__('app.status')" :options="__('app.teachers.statuses')" :value="request('status')" :placeholder="__('app.all')" col="col-md-2" />
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search"></i> {{ __('app.filter') }}</button>
            <a href="{{ route('teachers.index') }}" class="btn btn-light border">{{ __('app.reset') }}</a>
        </div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th>{{ __('app.teachers.matricule') }}</th><th>{{ __('app.teachers.full_name') }}</th><th>{{ __('app.teachers.speciality') }}</th>
                <th>{{ __('app.teachers.departments') }}</th><th style="min-width:150px">{{ __('app.teachers.load') }}</th><th>{{ __('app.status') }}</th><th></th>
            </tr></thead>
            <tbody>
            @forelse ($teachers as $t)
                <tr>
                    <td class="text-muted small">{{ $t->matricule }}</td>
                    <td><a href="{{ route('teachers.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->full_name }}</a><div class="small text-muted"><bdi>{{ $t->phone }}</bdi></div></td>
                    <td class="small">{{ $t->speciality }}</td>
                    <td>@foreach ($t->departments as $d)<span class="badge text-bg-light border me-1">{{ $d->code }}</span>@endforeach</td>
                    <td>@if ($semester)<x-load-bar :count="$t->current_groups" :max="$t->maxGroupsFor($semester->academic_year_id)" />@endif</td>
                    <td><x-status-badge :status="$t->status" group="teachers" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('assignments.create', ['teacher_id' => $t->id]) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('app.assignments.new') }}"><i class="bi bi-plus-circle"></i></a>
                        <a href="{{ route('teachers.show', $t) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">{{ __('app.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($teachers->hasPages())<div class="card-footer bg-white">{{ $teachers->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
