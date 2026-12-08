@extends('layouts.app')
@section('title', __('app.groups.title'))
@section('content')
@php
    $levels = __('app.levels');
    $programOptions = $programs->mapWithKeys(fn ($p) => [$p->id => $p->code.' – '.$p->name]);
    $yearOptions = $years->pluck('label', 'id');
@endphp
<x-page-header :title="__('app.groups.title')" icon="bi-people" step="5">
    @if (auth()->user()->canEdit())
        <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#bulkBox"><i class="bi bi-collection"></i> {{ __('app.groups.bulk') }}</button>
        <button class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#copyBox"><i class="bi bi-copy"></i> {{ __('app.groups.copy') }}</button>
        <button class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#oneBox"><i class="bi bi-plus-lg"></i> {{ __('app.add') }}</button>
    @endif
</x-page-header>
<x-help key="groups" />

<div class="collapse {{ $groups->isEmpty() && $years->isNotEmpty() ? 'show' : '' }}" id="bulkBox">
    <div class="card mb-3 border-primary">
        <div class="card-header"><i class="bi bi-collection"></i> {{ __('app.groups.bulk') }}</div>
        <div class="card-body">
            <form method="POST" action="{{ route('groups.bulk') }}" class="row g-2 align-items-end">
                @csrf
                <x-select name="academic_year_id" :label="__('app.academic_year')" :options="$yearOptions" :value="$yearId" required col="col-md-2" />
                <x-select name="program_id" :label="__('app.groups.program')" :options="$programOptions" :value="request('program_id')" required placeholder="—" col="col-md-4" />
                <x-select name="level" :label="__('app.groups.level')" :options="$levels" :value="request('level')" required col="col-md-2" />
                <x-input name="count" type="number" :label="__('app.groups.bulk_count')" value="6" min="1" max="30" required col="col-md-1" />
                <x-input name="prefix" :label="__('app.groups.bulk_prefix')" value="G" col="col-md-1" dir="ltr" />
                <x-input name="student_count" type="number" :label="__('app.groups.students')" col="col-md-1" min="0" />
                <div class="col-md-1"><button class="btn btn-primary w-100"><i class="bi bi-check2"></i></button></div>
            </form>
        </div>
    </div>
</div>

<div class="collapse" id="copyBox">
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-copy"></i> {{ __('app.groups.copy') }}</div>
        <div class="card-body">
            <form method="POST" action="{{ route('groups.copy') }}" class="row g-2 align-items-end">
                @csrf
                <x-select name="from_year" :label="__('app.groups.copy_from')" :options="$yearOptions" :value="$years->skip(1)->first()?->id" required col="col-md-4" />
                <x-select name="to_year" :label="__('app.groups.copy_to')" :options="$yearOptions" :value="$years->first()?->id" required col="col-md-4" />
                <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-copy"></i> {{ __('app.confirm') }}</button></div>
            </form>
        </div>
    </div>
</div>

<div class="collapse" id="oneBox">
    <div class="card mb-3">
        <div class="card-body">
            <form method="POST" action="{{ route('groups.store') }}" class="row g-2 align-items-end">
                @csrf
                <x-select name="academic_year_id" :label="__('app.academic_year')" :options="$yearOptions" :value="$yearId" required col="col-md-2" />
                <x-select name="program_id" :label="__('app.groups.program')" :options="$programOptions" required placeholder="—" col="col-md-4" />
                <x-select name="level" :label="__('app.groups.level')" :options="$levels" required col="col-md-2" />
                <x-input name="name" :label="__('app.groups.name')" required col="col-md-2" placeholder="G7" dir="ltr" />
                <x-input name="student_count" type="number" :label="__('app.groups.students')" col="col-md-1" />
                <div class="col-md-1"><button class="btn btn-primary w-100"><i class="bi bi-check2"></i></button></div>
            </form>
        </div>
    </div>
</div>

<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <x-select name="academic_year_id" :label="__('app.academic_year')" :options="$yearOptions" :value="$yearId" col="col-md-2" onchange="this.form.submit()" />
        <x-select name="program_id" :label="__('app.groups.program')" :options="$programOptions" :value="request('program_id')" :placeholder="__('app.all')" col="col-md-4" onchange="this.form.submit()" />
        <x-select name="level" :label="__('app.groups.level')" :options="$levels" :value="request('level')" :placeholder="__('app.all')" col="col-md-2" onchange="this.form.submit()" />
    </div>
</form>

@forelse ($groups->groupBy(fn ($g) => $g->program_id.'|'.$g->level) as $items)
    @php $first = $items->first(); @endphp
    <div class="card mb-3">
        <div class="card-header d-flex align-items-center gap-2">
            <span class="badge text-bg-primary">{{ $first->level }}</span>
            <strong>{{ $first->program->name }}</strong>
            <span class="text-muted small">· {{ $first->program->department->name }} · {{ $items->count() }} {{ mb_strtolower(__('app.nav.groups')) }}</span>
            <a href="{{ route('coverage', ['program_id' => $first->program_id, 'level' => $first->level]) }}" class="ms-auto btn btn-sm btn-outline-secondary"><i class="bi bi-grid-3x3-gap"></i> {{ __('app.nav.coverage') }}</a>
        </div>
        <div class="card-body d-flex flex-wrap gap-2">
            @foreach ($items as $g)
                <div class="border rounded-3 px-3 py-2 d-flex align-items-center gap-2 bg-white">
                    <span class="fw-bold">{{ $g->name }}</span>
                    @if ($g->student_count)<span class="text-muted small"><i class="bi bi-person"></i> {{ $g->student_count }}</span>@endif
                    <span class="badge text-bg-light border" title="{{ __('app.nav.assignments') }}"><i class="bi bi-link-45deg"></i> {{ $g->assignments_count }}</span>
                    <a href="{{ route('groups.edit', $g) }}" class="text-secondary"><i class="bi bi-pencil"></i></a>
                    @if ($g->assignments_count === 0)
                        <form method="POST" action="{{ route('groups.destroy', $g) }}" data-confirm="{{ __('app.confirm_delete') }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-link p-0 text-danger"><i class="bi bi-x-circle"></i></button></form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="card"><div class="card-body text-muted">{{ __('app.no_data') }}</div></div>
@endforelse
@endsection
