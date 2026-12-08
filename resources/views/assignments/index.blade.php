@extends('layouts.app')
@section('title', __('app.assignments.title'))
@section('content')
@php $canEdit = auth()->user()->canEdit(); $cur = \App\Models\Setting::get('currency'); @endphp
<x-page-header :title="__('app.assignments.title')" icon="bi-link-45deg" step="8">
    @if ($canEdit && $semester)
        <a href="{{ route('assignments.create', ['semester_id' => $semester->id]) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('app.assignments.new') }}</a>
        <a href="{{ route('coverage', ['semester_id' => $semester->id]) }}" class="btn btn-outline-primary"><i class="bi bi-grid-3x3-gap"></i> {{ __('app.nav.coverage') }}</a>
    @endif
</x-page-header>
<x-help key="assignments" />

<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <x-select name="semester_id" :label="__('app.semester')" :options="$semesters->pluck('label', 'id')" :value="$semester?->id" col="col-md-3" onchange="this.form.submit()" />
        <x-select name="department_id" :label="__('app.assignments.department')" :options="$departments->pluck('name', 'id')" :value="request('department_id')" :placeholder="__('app.all')" col="col-md-3" onchange="this.form.submit()" />
        <x-select name="teacher_id" :label="__('app.assignments.teacher')" :options="$teachers->pluck('full_name', 'id')" :value="request('teacher_id')" :placeholder="__('app.all')" col="col-md-3" onchange="this.form.submit()" />
        <x-select name="status" :label="__('app.status')" :options="__('app.assignments.statuses')" :value="request('status')" :placeholder="__('app.all')" col="col-md-2" onchange="this.form.submit()" />
        <div class="col-md-1"><a href="{{ route('assignments.index', ['semester_id' => $semester?->id]) }}" class="btn btn-light border w-100" title="{{ __('app.reset') }}"><i class="bi bi-x-lg"></i></a></div>
    </div>
</form>

<form method="POST" action="{{ route('assignments.confirm') }}" id="bulkForm">
    @csrf
    <div class="card">
        <div class="card-header d-flex align-items-center gap-2">
            <span>{{ $assignments->count() }} {{ mb_strtolower(__('app.nav.assignments')) }} · {{ $assignments->where('status', '!=', 'cancelled')->sum('hours') }} {{ __('app.hours_unit') }}</span>
            @if ($canEdit)<button class="btn btn-sm btn-success ms-auto"><i class="bi bi-check2-all"></i> {{ __('app.assignments.confirm_selected') }}</button>@endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th style="width:32px">@if ($canEdit)<input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.sel').forEach(c => c.checked = this.checked)">@endif</th>
                    <th>{{ __('app.assignments.teacher') }}</th><th>{{ __('app.assignments.group') }}</th><th>{{ __('app.assignments.course') }}</th>
                    <th>{{ __('app.assignments.hours') }}</th><th>{{ __('app.assignments.amount') }}</th><th>{{ __('app.status') }}</th><th></th>
                </tr></thead>
                <tbody>
                @forelse ($assignments as $a)
                    <tr class="{{ $a->status === 'cancelled' ? 'text-muted' : '' }}">
                        <td>@if ($canEdit && $a->status === 'proposed')<input type="checkbox" class="form-check-input sel" name="ids[]" value="{{ $a->id }}">@endif</td>
                        <td><a href="{{ route('teachers.show', $a->teacher) }}" class="fw-semibold text-decoration-none">{{ $a->teacher->full_name }}</a></td>
                        <td><span class="badge text-bg-light border">{{ $a->group->label }}</span><div class="small text-muted">{{ $a->group->program->department->code }}</div></td>
                        <td class="small">{{ $a->course->label }}</td>
                        <td>{{ $a->hours }}</td>
                        <td class="small">{{ \App\Support\Format::money($a->amount, $cur) }}</td>
                        <td><x-status-badge :status="$a->status" group="assignments" />
                            @if ($a->renewed_from_id)<span class="badge text-bg-info-subtle text-info-emphasis" title="{{ $a->renewedFrom?->semester?->label }}"><i class="bi bi-arrow-repeat"></i> {{ __('app.assignments.renewed') }}</span>@endif</td>
                        <td class="text-end text-nowrap">@if ($canEdit)<a href="{{ route('assignments.edit', $a) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-muted">{{ __('app.no_data') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>
@endsection
