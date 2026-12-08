@extends('layouts.app')
@section('title', $teacher->full_name)
@section('content')
@php $canEdit = auth()->user()->canEdit(); $cur = \App\Models\Setting::get('currency'); @endphp
<x-page-header :title="$teacher->full_name" icon="bi-person-badge">
    <a href="{{ route('teachers.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
    @if ($canEdit)
        <a href="{{ route('assignments.create', ['teacher_id' => $teacher->id]) }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> {{ __('app.assignments.new') }}</a>
        <a href="{{ route('teachers.edit', $teacher) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> {{ __('app.edit') }}</a>
        @if ($teacher->assignments()->doesntExist() && $teacher->contracts->isEmpty())<x-delete-button :action="route('teachers.destroy', $teacher)" :label="__('app.delete')" />@endif
    @endif
</x-page-header>
<x-help key="teacher_show" />

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <x-status-badge :status="$teacher->status" group="teachers" />
                    @if ($teacher->status === 'active' && $blocking->isEmpty())
                        <span class="badge badge-soft badge-confirmed"><i class="bi bi-arrow-repeat"></i> {{ __('app.teachers.renewable') }}</span>
                    @else
                        <span class="badge badge-soft badge-blacklisted"><i class="bi bi-slash-circle"></i> {{ __('app.teachers.not_renewable') }}</span>
                    @endif
                    <span class="ms-auto small text-muted">{{ $teacher->matricule }}</span>
                </div>
                @if ($semester)
                    <div class="mb-3">
                        <div class="small text-muted mb-1">{{ __('app.teachers.load') }} ({{ $semester->label }})</div>
                        <x-load-bar :count="$load" :max="$max" />
                    </div>
                @endif
                <dl class="row small mb-0">
                    @foreach ([
                        'speciality' => $teacher->speciality, 'degree' => $teacher->highest_degree, 'employer' => $teacher->employer,
                        'phone' => $teacher->phone, 'nationality' => $teacher->nationality, 'id_number' => $teacher->id_number,
                        'bank_name' => $teacher->bank_name, 'bank_account' => $teacher->bank_account,
                        'hourly_rate' => \App\Support\Format::money($teacher->effectiveHourlyRate(), $cur),
                    ] as $k => $v)
                        @if ($v)<dt class="col-5 text-muted fw-normal">{{ __('app.teachers.'.$k) }}</dt><dd class="col-7"><bdi>{{ $v }}</bdi></dd>@endif
                    @endforeach
                    @if ($teacher->email)<dt class="col-5 text-muted fw-normal">{{ __('app.email') }}</dt><dd class="col-7 text-break">{{ $teacher->email }}</dd>@endif
                </dl>
                <div class="mt-2">@foreach ($teacher->departments as $d)<span class="badge text-bg-light border me-1">{{ $d->code }} · {{ $d->name }}</span>@endforeach</div>
                @if ($teacher->notes)<div class="alert alert-light border small mt-3 mb-0">{{ $teacher->notes }}</div>@endif
            </div>
        </div>

        {{-- Dérogations --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-sliders"></i> {{ __('app.nav.exceptions') }}</div>
            <ul class="list-group list-group-flush">
                @forelse ($teacher->limitExceptions as $ex)
                    <li class="list-group-item small">
                        <strong>{{ $ex->academicYear->label }}</strong> → {{ $ex->max_groups }} {{ mb_strtolower(__('app.nav.groups')) }}
                        <div class="text-muted">{{ $ex->reason }} — {{ $ex->approver?->name }}</div>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">{{ __('app.exceptions.default_limit', ['max' => \App\Models\Setting::get('default_max_groups')]) }}</li>
                @endforelse
            </ul>
            @if ($canEdit)
            <div class="card-body border-top">
                <form method="POST" action="{{ route('exceptions.store') }}">
                    @csrf <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                    <div class="row g-2">
                        <x-select name="academic_year_id" :options="$years->pluck('label', 'id')" :value="$semester?->academic_year_id" col="col-7" />
                        <div class="col-5"><input type="number" name="max_groups" min="1" max="20" value="{{ $max + 1 }}" class="form-control" required title="{{ __('app.exceptions.max_groups') }}"></div>
                        <div class="col-12"><textarea name="reason" class="form-control" rows="2" required placeholder="{{ __('app.exceptions.reason') }}"></textarea></div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-plus-lg"></i> {{ __('app.exceptions.new') }}</button></div>
                    </div>
                </form>
            </div>
            @endif
        </div>

        {{-- Erreurs --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-exclamation-triangle"></i> {{ __('app.incidents.title') }}</div>
            <ul class="list-group list-group-flush">
                @forelse ($teacher->incidents as $inc)
                    <li class="list-group-item small {{ $inc->blocks_renewal ? 'list-group-item-danger' : '' }}">
                        <div class="d-flex"><strong>{{ __('app.incidents.types.'.$inc->type) }}</strong><span class="ms-auto text-muted">{{ $inc->occurred_on->format('d/m/Y') }}</span></div>
                        <div>{{ $inc->description }}</div>
                        <div class="text-muted">{{ __('app.incidents.severities.'.$inc->severity) }}@if ($inc->semester) · {{ $inc->semester->label }}@endif @if ($inc->blocks_renewal)· <strong>{{ __('app.incidents.blocks_renewal') }}</strong>@endif</div>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">{{ __('app.no_data') }}</li>
                @endforelse
            </ul>
            @if ($canEdit)
            <div class="card-body border-top">
                <button class="btn btn-sm btn-outline-danger w-100" data-bs-toggle="collapse" data-bs-target="#incForm"><i class="bi bi-flag"></i> {{ __('app.incidents.new') }}</button>
                <form method="POST" action="{{ route('incidents.store') }}" class="collapse mt-2" id="incForm">
                    @csrf <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                    <x-select name="type" :label="__('app.incidents.type')" :options="__('app.incidents.types')" required />
                    <div class="row">
                        <x-input name="occurred_on" type="date" :label="__('app.date')" :value="now()->format('Y-m-d')" required col="col-6 mb-3" />
                        <x-select name="severity" :label="__('app.incidents.severity')" :options="__('app.incidents.severities')" col="col-6 mb-3" />
                    </div>
                    <x-select name="semester_id" :label="__('app.semester')" :options="$semesters->pluck('label', 'id')" :value="$semester?->id" placeholder="—" />
                    <x-input name="description" type="textarea" :label="__('app.incidents.description')" required />
                    <div class="form-check mb-2">
                        <input type="hidden" name="blocks_renewal" value="0">
                        <input class="form-check-input" type="checkbox" name="blocks_renewal" value="1" id="blk">
                        <label class="form-check-label fw-semibold" for="blk">{{ __('app.incidents.blocks_renewal') }}</label>
                        <div class="form-text">{{ __('app.incidents.blocks_hint') }}</div>
                    </div>
                    <button class="btn btn-danger btn-sm w-100">{{ __('app.save') }}</button>
                </form>
            </div>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-file-earmark-text"></i> {{ __('app.nav.contracts') }}</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>{{ __('app.contracts.number') }}</th><th>{{ __('app.semester') }}</th><th>{{ __('app.contracts.total_hours') }}</th><th>{{ __('app.contracts.total_amount') }}</th><th>{{ __('app.status') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($teacher->contracts as $c)
                        <tr>
                            <td class="small" dir="ltr">{{ $c->number }}</td><td>{{ $c->semester->label }}</td><td>{{ $c->total_hours }} {{ __('app.hours_unit') }}</td>
                            <td>{{ \App\Support\Format::money($c->total_amount, $c->currency) }}</td><td><x-status-badge :status="$c->status" group="contracts" /></td>
                            <td class="text-end"><a href="{{ route('contracts.show', $c) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">{{ __('app.no_data') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history"></i> {{ __('app.teachers.history') }}</div>
            <div class="card-body">
                @forelse ($history as $label => $items)
                    <h3 class="h6 fw-bold text-brand mt-2">{{ $label }} <span class="text-muted fw-normal small">· {{ $items->where('status', '!=', 'cancelled')->pluck('student_group_id')->unique()->count() }} {{ mb_strtolower(__('app.nav.groups')) }} · {{ $items->where('status', '!=', 'cancelled')->sum('hours') }} {{ __('app.hours_unit') }}</span></h3>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>{{ __('app.assignments.group') }}</th><th>{{ __('app.assignments.course') }}</th><th>{{ __('app.assignments.hours') }}</th><th>{{ __('app.status') }}</th><th></th></tr></thead>
                            <tbody>
                            @foreach ($items as $a)
                                <tr>
                                    <td>{{ $a->group->label }}</td><td>{{ $a->course->label }}</td><td>{{ $a->hours }}</td>
                                    <td><x-status-badge :status="$a->status" group="assignments" /> @if ($a->renewed_from_id)<span class="badge text-bg-info-subtle text-info-emphasis"><i class="bi bi-arrow-repeat"></i></span>@endif</td>
                                    <td class="text-end">@if ($canEdit)<a href="{{ route('assignments.edit', $a) }}" class="btn btn-sm btn-link"><i class="bi bi-pencil"></i></a>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @empty
                    <div class="text-muted">{{ __('app.no_data') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
