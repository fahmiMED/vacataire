@extends('layouts.app')
@section('title', __('app.courses.title'))
@section('content')
<x-page-header :title="__('app.courses.title')" icon="bi-journal-bookmark" step="6">
    <a href="{{ route('courses.create', request()->only('program_id', 'level', 'semester_number')) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('app.courses.new') }}</a>
</x-page-header>
<x-help key="courses" />
<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <x-select name="program_id" :label="__('app.groups.program')" :options="$programs->mapWithKeys(fn ($p) => [$p->id => $p->code.' – '.$p->name])" :value="request('program_id')" :placeholder="__('app.all')" col="col-md-4" onchange="this.form.submit()" />
        <x-select name="level" :label="__('app.groups.level')" :options="__('app.levels')" :value="request('level')" :placeholder="__('app.all')" col="col-md-2" onchange="this.form.submit()" />
        <x-select name="semester_number" :label="__('app.semester')" :options="[1 => __('app.semester').' 1', 2 => __('app.semester').' 2']" :value="request('semester_number')" :placeholder="__('app.all')" col="col-md-2" onchange="this.form.submit()" />
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('app.code') }}</th><th>{{ __('app.name') }}</th><th>{{ __('app.groups.program') }}</th><th>{{ __('app.groups.level') }}</th><th>{{ __('app.semester') }}</th><th>{{ __('app.courses.hours') }}</th><th>{{ __('app.courses.follow_up') }}</th><th class="text-end">{{ __('app.actions') }}</th></tr></thead>
            <tbody>
            @forelse ($courses as $c)
                <tr>
                    <td><span class="badge text-bg-light border">{{ $c->code }}</span></td>
                    <td class="fw-semibold">{{ $c->name }}</td>
                    <td>{{ $c->program->code }}</td>
                    <td>{{ $c->level }}</td>
                    <td>S{{ $c->semester_number }}</td>
                    <td>{{ $c->hours }} {{ __('app.hours_unit') }}</td>
                    <td class="small">{{ $c->followUp?->label }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('courses.edit', $c) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <x-delete-button :action="route('courses.destroy', $c)" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-muted">{{ __('app.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
