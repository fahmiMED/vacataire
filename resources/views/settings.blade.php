@extends('layouts.app')
@section('title', __('app.settings.title'))
@section('content')
<x-page-header :title="__('app.settings.title')" icon="bi-gear" step="1" />
<x-help key="settings" />
<form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <x-input name="institution_name_fr" :label="__('app.settings.institution_name_fr')" :value="$values['institution_name_fr']" required />
                    <x-input name="institution_name_ar" :label="__('app.settings.institution_name_ar')" :value="$values['institution_name_ar']" dir="rtl" />
                    <x-input name="institution_name_en" :label="__('app.settings.institution_name_en')" :value="$values['institution_name_en']" dir="ltr" />
                    <div class="row">
                        <x-input name="city" :label="__('app.settings.city')" :value="$values['city']" col="col-md-4 mb-3" />
                        <x-input name="signatory_name" :label="__('app.settings.signatory_name')" :value="$values['signatory_name']" col="col-md-4 mb-3" />
                        <x-input name="signatory_title" :label="__('app.settings.signatory_title')" :value="$values['signatory_title']" col="col-md-4 mb-3" />
                    </div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body row">
                    <x-input name="default_max_groups" type="number" min="1" max="20" :label="__('app.settings.default_max_groups')" :value="$values['default_max_groups']" required col="col-md-6 mb-3" />
                    <x-input name="default_hourly_rate" type="number" step="0.01" :label="__('app.settings.default_hourly_rate')" :value="$values['default_hourly_rate']" required col="col-md-3 mb-3" />
                    <x-input name="currency" :label="__('app.settings.currency')" :value="$values['currency']" required col="col-md-3 mb-3" dir="ltr" />
                    <x-input name="contract_prefix" :label="__('app.settings.contract_prefix')" :value="$values['contract_prefix']" required col="col-md-6 mb-3" dir="ltr" />
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">{{ __('app.settings.logo') }}</div>
                <div class="card-body text-center">
                    <img src="{{ \App\Models\Setting::logoUrl() }}" alt="logo" class="mb-3 border rounded p-2 bg-white" style="max-height:140px;max-width:100%">
                    <input type="file" name="logo" class="form-control" accept=".png,.jpg,.jpeg,.svg,.webp">
                    <div class="form-text">{{ __('app.settings.logo_hint') }}</div>
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-100"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </div>
    </div>
</form>
@endsection
