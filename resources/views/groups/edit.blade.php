@extends('layouts.app')
@section('title', __('app.groups.title'))
@section('content')
<x-page-header :title="__('app.edit').' : '.$group->label" icon="bi-people" step="5">
    <a href="{{ route('groups.index', ['academic_year_id' => $group->academic_year_id]) }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
</x-page-header>
<div class="card" style="max-width: 760px">
    <div class="card-body">
        <form method="POST" action="{{ route('groups.update', $group) }}">
            @csrf @method('PUT')
            <div class="row">
                <x-select name="academic_year_id" :label="__('app.academic_year')" :options="$years->pluck('label', 'id')" :value="$group->academic_year_id" required col="col-md-4 mb-3" />
                <x-select name="program_id" :label="__('app.groups.program')" :options="$programs->mapWithKeys(fn ($p) => [$p->id => $p->code.' – '.$p->name])" :value="$group->program_id" required col="col-md-8 mb-3" />
                <x-select name="level" :label="__('app.groups.level')" :options="__('app.levels')" :value="$group->level" required col="col-md-4 mb-3" />
                <x-input name="name" :label="__('app.groups.name')" :value="$group->name" required col="col-md-4 mb-3" dir="ltr" />
                <x-input name="student_count" type="number" :label="__('app.groups.students')" :value="$group->student_count" col="col-md-4 mb-3" />
            </div>
            <button class="btn btn-primary"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </form>
    </div>
</div>
@endsection
