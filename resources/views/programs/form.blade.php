@extends('layouts.app')
@section('title', __('app.programs.title'))
@section('content')
<x-page-header :title="$program->exists ? __('app.edit').' : '.$program->name : __('app.programs.new')" icon="bi-diagram-3" step="4">
    <a href="{{ route('programs.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
</x-page-header>
<x-help key="programs" />
<div class="card" style="max-width: 760px">
    <div class="card-body">
        <form method="POST" action="{{ $program->exists ? route('programs.update', $program) : route('programs.store') }}">
            @csrf @if ($program->exists) @method('PUT') @endif
            <div class="row">
                <x-select name="department_id" :label="__('app.programs.department')" :options="$departments->pluck('name', 'id')" :value="$program->department_id" required :placeholder="'—'" col="col-md-8 mb-3" />
                <x-input name="code" :label="__('app.code')" :value="$program->code" required col="col-md-4 mb-3" placeholder="COMPTA" dir="ltr" />
            </div>
            <x-input name="name_fr" :label="__('app.name_fr')" :value="$program->name_fr" required />
            <x-input name="name_ar" :label="__('app.name_ar')" :value="$program->name_ar" dir="rtl" />
            <x-input name="name_en" :label="__('app.name_en')" :value="$program->name_en" dir="ltr" />
            <button class="btn btn-primary"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </form>
    </div>
</div>
@endsection
