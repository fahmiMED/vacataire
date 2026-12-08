@extends('layouts.app')
@section('title', __('app.departments.title'))
@section('content')
<x-page-header :title="$department->exists ? __('app.edit').' : '.$department->name : __('app.departments.new')" icon="bi-buildings" step="3">
    <a href="{{ route('departments.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
</x-page-header>
<x-help key="departments" />
<div class="card" style="max-width: 760px">
    <div class="card-body">
        <form method="POST" action="{{ $department->exists ? route('departments.update', $department) : route('departments.store') }}">
            @csrf @if ($department->exists) @method('PUT') @endif
            <div class="row">
                <x-input name="code" :label="__('app.code')" :value="$department->code" required col="col-md-4 mb-3" placeholder="FIN" dir="ltr" />
                <x-input name="head_name" :label="__('app.departments.head')" :value="$department->head_name" col="col-md-8 mb-3" />
            </div>
            <x-input name="name_fr" :label="__('app.name_fr')" :value="$department->name_fr" required />
            <x-input name="name_ar" :label="__('app.name_ar')" :value="$department->name_ar" dir="rtl" />
            <x-input name="name_en" :label="__('app.name_en')" :value="$department->name_en" dir="ltr" />
            <button class="btn btn-primary"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </form>
    </div>
</div>
@endsection
