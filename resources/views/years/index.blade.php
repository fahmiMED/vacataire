@extends('layouts.app')
@section('title', __('app.years.title'))
@section('content')
<x-page-header :title="__('app.years.title')" icon="bi-calendar3" step="2" />
<x-help key="years" />

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle"></i> {{ __('app.years.new') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('years.store') }}">
                    @csrf
                    <x-input name="label" :label="__('app.years.label')" :value="$suggested" required placeholder="2026-2027" dir="ltr" />
                    <div class="row">
                        <x-input name="start_date" type="date" :label="__('app.years.start')" col="col-6 mb-3" />
                        <x-input name="end_date" type="date" :label="__('app.years.end')" col="col-6 mb-3" />
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-check2"></i> {{ __('app.create') }}</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        @forelse ($years as $year)
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center gap-2">
                    <span class="fs-5 fw-bold text-brand">{{ $year->label }}</span>
                    @if ($year->is_current)<span class="badge text-bg-success">{{ __('app.current') }}</span>@endif
                    <span class="text-muted small ms-2">{{ $year->groups_count }} {{ mb_strtolower(__('app.nav.groups')) }}</span>
                    <div class="ms-auto"><x-delete-button :action="route('years.destroy', $year)" /></div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ($year->semesters as $s)
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 {{ $s->is_current ? 'border-success bg-success-subtle' : '' }}">
                                    <div class="d-flex align-items-center mb-2">
                                        <strong>{{ __('app.semester') }} {{ $s->number }}</strong>
                                        @if ($s->is_current)
                                            <span class="badge text-bg-success ms-2"><i class="bi bi-check-circle"></i> {{ __('app.current') }}</span>
                                        @else
                                            <form method="POST" action="{{ route('semesters.current', $s) }}" class="ms-auto">@csrf
                                                <button class="btn btn-sm btn-outline-success">{{ __('app.set_current') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('semesters.update', $s) }}" class="row g-2 align-items-end">
                                        @csrf @method('PUT')
                                        <div class="col-5"><label class="form-label small">{{ __('app.years.start') }}</label><input type="date" name="start_date" value="{{ $s->start_date?->format('Y-m-d') }}" class="form-control form-control-sm"></div>
                                        <div class="col-5"><label class="form-label small">{{ __('app.years.end') }}</label><input type="date" name="end_date" value="{{ $s->end_date?->format('Y-m-d') }}" class="form-control form-control-sm"></div>
                                        <div class="col-2"><button class="btn btn-sm btn-primary w-100" title="{{ __('app.save') }}"><i class="bi bi-save"></i></button></div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="card"><div class="card-body text-muted">{{ __('app.no_data') }}</div></div>
        @endforelse
    </div>
</div>
@endsection
