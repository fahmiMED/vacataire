@extends('layouts.app')
@section('title', __('app.renewal.title'))
@section('content')
@php $options = $semesters->pluck('label', 'id'); @endphp
<x-page-header :title="__('app.renewal.title')" icon="bi-arrow-repeat" />
<x-help key="renewal" />

<div class="wizard-steps">
    <span class="ws {{ $rows === null ? 'on' : '' }}"><span class="badge rounded-pill text-bg-light">1</span> {{ __('app.renewal.step1') }}</span>
    <span class="ws {{ $rows !== null ? 'on' : '' }}"><span class="badge rounded-pill text-bg-light">2</span> {{ __('app.renewal.step2') }}</span>
</div>

<form class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <x-select name="source_id" :label="__('app.renewal.source')" :options="$options" :value="$source?->id ?? $defaultSource?->id" required col="col-md-4" />
        <div class="col-md-1 text-center fs-3 text-muted"><i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></div>
        <x-select name="target_id" :label="__('app.renewal.target')" :options="$options" :value="$target?->id ?? $defaultTarget?->id" required col="col-md-4" />
        <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-eye"></i> {{ __('app.renewal.preview') }}</button></div>
    </div>
</form>

@if ($rows !== null)
    <div class="alert alert-info py-2"><i class="bi bi-info-circle"></i>
        {{ $source->academic_year_id === $target->academic_year_id ? __('app.renewal.mode_same_year') : __('app.renewal.mode_next_year') }}
    </div>
    @if ($rows->isEmpty())
        <div class="card"><div class="card-body text-muted">{{ __('app.renewal.nothing') }}</div></div>
    @else
    <form method="POST" action="{{ route('renewal.apply') }}">
        @csrf
        <input type="hidden" name="source_id" value="{{ $source->id }}">
        <input type="hidden" name="target_id" value="{{ $target->id }}">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span>{{ $source->label }} → {{ $target->label }}</span>
                <span class="badge text-bg-success ms-2">{{ $rows->where('selected', true)->count() }} / {{ $rows->count() }}</span>
                @if (auth()->user()->canEdit())<button class="btn btn-success ms-auto"><i class="bi bi-check2-all"></i> {{ __('app.renewal.apply') }}</button>@endif
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr>
                        <th style="width:32px"><input type="checkbox" class="form-check-input" title="{{ __('app.renewal.select_all') }}" onclick="document.querySelectorAll('.sel').forEach(c => c.checked = this.checked)"></th>
                        <th>{{ __('app.assignments.teacher') }}</th><th>{{ __('app.renewal.source_line') }}</th><th>{{ __('app.renewal.target_line') }}</th><th>{{ __('app.renewal.issues') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        @php $id = $row->assignment->id; $hard = array_intersect($row->issues, ['no_target_group', 'already_renewed']); @endphp
                        <tr class="{{ in_array('blocking_incident', $row->issues) || str_starts_with(implode(',', $row->issues), 'teacher_') ? 'table-danger' : ($row->selected ? '' : 'table-light') }}">
                            <td>@if (! $hard)<input type="checkbox" class="form-check-input sel" name="lines[{{ $id }}][selected]" value="1" @checked($row->selected)>@endif</td>
                            <td><a href="{{ route('teachers.show', $row->teacher) }}" class="fw-semibold">{{ $row->teacher->full_name }}</a></td>
                            <td class="small"><span class="badge text-bg-light border">{{ $row->assignment->group->label }}</span><div>{{ $row->assignment->course->label }}</div></td>
                            <td class="small" style="min-width:260px">
                                @if ($row->target_group)
                                    <span class="badge text-bg-primary">{{ $row->target_group->label }}</span>
                                    <select name="lines[{{ $id }}][course_id]" class="form-select form-select-sm mt-1">
                                        <option value="">—</option>
                                        @foreach ($row->candidate_courses as $c)
                                            <option value="{{ $c->id }}" @selected($row->target_course?->id === $c->id)>{{ $c->label }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small">
                                @forelse ($row->issues as $issue)
                                    <span class="badge {{ in_array($issue, ['blocking_incident', 'teacher_blacklisted', 'teacher_inactive']) ? 'text-bg-danger' : 'text-bg-warning' }} mb-1">{{ __('app.renewal_issue.'.$issue) }}</span>
                                @empty
                                    <span class="badge text-bg-success"><i class="bi bi-check-lg"></i> OK</span>
                                @endforelse
                                @foreach ($row->blocking as $b)<div class="text-danger">{{ __('app.incidents.types.'.$b->type) }} – {{ \Illuminate\Support\Str::limit($b->description, 60) }}</div>@endforeach
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
    @endif
@endif
@endsection
