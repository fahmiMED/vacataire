@extends('layouts.app')
@section('title', __('app.programs.title'))
@section('content')
<x-page-header :title="__('app.programs.title')" icon="bi-diagram-3" step="4">
    <a href="{{ route('programs.create', ['department_id' => request('department_id')]) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('app.programs.new') }}</a>
</x-page-header>
<x-help key="programs" />
<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <x-select name="department_id" :label="__('app.programs.department')" :options="$departments->pluck('name', 'id')" :value="request('department_id')" :placeholder="__('app.all')" col="col-md-4" onchange="this.form.submit()" />
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('app.code') }}</th><th>{{ __('app.name') }}</th><th>{{ __('app.programs.department') }}</th><th>{{ __('app.programs.groups_count') }}</th><th>{{ __('app.programs.courses_count') }}</th><th class="text-end">{{ __('app.actions') }}</th></tr></thead>
            <tbody>
            @forelse ($programs as $p)
                <tr>
                    <td><span class="badge text-bg-light border">{{ $p->code }}</span></td>
                    <td class="fw-semibold">{{ $p->name }}</td>
                    <td>{{ $p->department->name }}</td>
                    <td><a href="{{ route('groups.index', ['program_id' => $p->id]) }}">{{ $p->groups_count }}</a></td>
                    <td><a href="{{ route('courses.index', ['program_id' => $p->id]) }}">{{ $p->courses_count }}</a></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('programs.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <x-delete-button :action="route('programs.destroy', $p)" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">{{ __('app.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
