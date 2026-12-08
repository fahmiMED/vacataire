@extends('layouts.app')
@section('title', __('app.departments.title'))
@section('content')
<x-page-header :title="__('app.departments.title')" icon="bi-buildings" step="3">
    <a href="{{ route('departments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('app.departments.new') }}</a>
</x-page-header>
<x-help key="departments" />
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('app.code') }}</th><th>{{ __('app.name') }}</th><th>{{ __('app.departments.head') }}</th><th>{{ __('app.departments.programs_count') }}</th><th>{{ __('app.departments.teachers_count') }}</th><th class="text-end">{{ __('app.actions') }}</th></tr></thead>
            <tbody>
            @forelse ($departments as $d)
                <tr>
                    <td><span class="badge text-bg-light border">{{ $d->code }}</span></td>
                    <td class="fw-semibold">{{ $d->name }}</td>
                    <td>{{ $d->head_name }}</td>
                    <td><a href="{{ route('programs.index', ['department_id' => $d->id]) }}">{{ $d->programs_count }}</a></td>
                    <td><a href="{{ route('teachers.index', ['department_id' => $d->id]) }}">{{ $d->teachers_count }}</a></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('programs.create', ['department_id' => $d->id]) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('app.programs.new') }}"><i class="bi bi-diagram-3"></i> +</a>
                        <a href="{{ route('departments.edit', $d) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <x-delete-button :action="route('departments.destroy', $d)" />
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
