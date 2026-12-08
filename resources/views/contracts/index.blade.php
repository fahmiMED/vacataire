@extends('layouts.app')
@section('title', __('app.contracts.title'))
@section('content')
@php $canEdit = auth()->user()->canEdit(); $langs = __('app.languages'); @endphp
<x-page-header :title="__('app.contracts.title')" icon="bi-file-earmark-text" step="9" />
<x-help key="contracts" />

@if ($semester && $canEdit)
<div class="card mb-3 border-warning">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span><i class="bi bi-hourglass-split"></i> {{ __('app.contracts.eligible') }} — {{ $semester->label }}</span>
        <form class="ms-auto d-flex gap-2"><select name="semester_id" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach ($semesters as $s)<option value="{{ $s->id }}" @selected($s->id === $semester->id)>{{ $s->label }}</option>@endforeach
        </select></form>
    </div>
    <div class="card-body">
        @if ($eligible->isEmpty())
            <span class="text-muted">{{ __('app.contracts.none_missing') }}</span>
        @else
            <form method="POST" action="{{ route('contracts.missing') }}" class="d-flex flex-wrap gap-2 align-items-center mb-3">
                @csrf <input type="hidden" name="semester_id" value="{{ $semester->id }}">
                <label class="small fw-semibold">{{ __('app.contracts.language') }}</label>
                <select name="language" class="form-select form-select-sm w-auto">@foreach ($langs as $k => $v)<option value="{{ $k }}" @selected($k === app()->getLocale())>{{ $v }}</option>@endforeach</select>
                <button class="btn btn-gold"><i class="bi bi-files"></i> {{ __('app.contracts.generate_missing') }} ({{ $eligible->count() }})</button>
            </form>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($eligible as $t)
                    <form method="POST" action="{{ route('contracts.store') }}" class="border rounded-3 px-2 py-1 d-flex align-items-center gap-2 bg-white">
                        @csrf <input type="hidden" name="teacher_id" value="{{ $t->id }}"><input type="hidden" name="semester_id" value="{{ $semester->id }}">
                        <input type="hidden" name="language" value="{{ app()->getLocale() }}">
                        <span class="small fw-semibold">{{ $t->full_name }}</span>
                        <button class="btn btn-sm btn-outline-primary py-0" title="{{ __('app.contracts.generate') }}"><i class="bi bi-file-earmark-plus"></i></button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endif

<h2 class="h5 fw-bold text-brand"><i class="bi bi-archive"></i> {{ __('app.contracts.archive') }}</h2>
<form class="card card-body mb-3 py-2">
    <input type="hidden" name="semester_id" value="{{ $semester?->id }}">
    <div class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label">{{ __('app.contracts.number') }}</label><input name="q" value="{{ request('q') }}" class="form-control" dir="ltr"></div>
        <x-select name="academic_year_id" :label="__('app.academic_year')" :options="$years->pluck('label', 'id')" :value="request('academic_year_id')" :placeholder="__('app.all')" col="col-md-2" />
        <x-select name="filter_semester_id" :label="__('app.semester')" :options="$semesters->pluck('label', 'id')" :value="request('filter_semester_id')" :placeholder="__('app.all')" col="col-md-2" />
        <x-select name="teacher_id" :label="__('app.assignments.teacher')" :options="$teachers->pluck('full_name', 'id')" :value="request('teacher_id')" :placeholder="__('app.all')" col="col-md-3" />
        <x-select name="status" :label="__('app.status')" :options="__('app.contracts.statuses')" :value="request('status')" :placeholder="__('app.all')" col="col-md-1" />
        <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search"></i></button><a href="{{ route('contracts.index') }}" class="btn btn-light border">{{ __('app.reset') }}</a></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('app.contracts.number') }}</th><th>{{ __('app.assignments.teacher') }}</th><th>{{ __('app.semester') }}</th><th>{{ __('app.contracts.issued_on') }}</th><th>{{ __('app.contracts.total_hours') }}</th><th>{{ __('app.contracts.total_amount') }}</th><th>{{ __('app.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($contracts as $c)
                <tr class="{{ $c->status === 'cancelled' ? 'text-muted' : '' }}">
                    <td class="small fw-semibold" dir="ltr">{{ $c->number }}</td>
                    <td>{{ $c->teacher->full_name }}</td>
                    <td>{{ $c->semester->label }}</td>
                    <td class="small">{{ $c->issued_on->format('d/m/Y') }}</td>
                    <td>{{ $c->total_hours }} {{ __('app.hours_unit') }}</td>
                    <td>{{ \App\Support\Format::money($c->total_amount, $c->currency) }}</td>
                    <td><x-status-badge :status="$c->status" group="contracts" />@if ($c->signed_file) <i class="bi bi-paperclip" title="{{ __('app.contracts.view_scan') }}"></i>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('contracts.show', $c) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('contracts.print', $c) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-muted">{{ __('app.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($contracts->hasPages())<div class="card-footer bg-white">{{ $contracts->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
