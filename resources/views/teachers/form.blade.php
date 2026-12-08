@extends('layouts.app')
@section('title', __('app.teachers.title'))
@section('content')
@php $selected = old('departments', $teacher->departments?->pluck('id')->all() ?? []); @endphp
<x-page-header :title="$teacher->exists ? __('app.edit').' : '.$teacher->full_name : __('app.teachers.new')" icon="bi-person-badge" step="7">
    <a href="{{ $teacher->exists ? route('teachers.show', $teacher) : route('teachers.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
</x-page-header>
<x-help key="teachers" />
<form method="POST" action="{{ $teacher->exists ? route('teachers.update', $teacher) : route('teachers.store') }}">
    @csrf @if ($teacher->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">1</span> {{ __('app.teachers.identity') }}</div>
                <div class="card-body row">
                    <x-input name="matricule" :label="__('app.teachers.matricule')" :value="$teacher->matricule" required col="col-md-3 mb-3" dir="ltr" />
                    <x-input name="title" :label="__('app.teachers.title_civ')" :value="$teacher->title" col="col-md-2 mb-3" placeholder="Dr" />
                    <x-input name="first_name" :label="__('app.teachers.first_name')" :value="$teacher->first_name" required col="col-md-3 mb-3" />
                    <x-input name="last_name" :label="__('app.teachers.last_name')" :value="$teacher->last_name" required col="col-md-4 mb-3" />
                    <x-select name="gender" :label="__('app.teachers.gender')" :options="__('app.teachers.genders')" :value="$teacher->gender" placeholder="—" col="col-md-3 mb-3" />
                    <x-input name="nationality" :label="__('app.teachers.nationality')" :value="$teacher->nationality" col="col-md-3 mb-3" />
                    <x-input name="id_number" :label="__('app.teachers.id_number')" :value="$teacher->id_number" col="col-md-6 mb-3" dir="ltr" />
                    <x-input name="email" type="email" :label="__('app.email')" :value="$teacher->email" col="col-md-6 mb-3" dir="ltr" />
                    <x-input name="phone" :label="__('app.teachers.phone')" :value="$teacher->phone" col="col-md-6 mb-3" dir="ltr" placeholder="+253 77 …" />
                    <x-input name="address" type="textarea" :label="__('app.teachers.address')" :value="$teacher->address" col="col-12 mb-1" />
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">2</span> {{ __('app.teachers.professional') }}</div>
                <div class="card-body row">
                    <x-input name="highest_degree" :label="__('app.teachers.degree')" :value="$teacher->highest_degree" col="col-md-6 mb-3" placeholder="Doctorat, Master…" />
                    <x-input name="speciality" :label="__('app.teachers.speciality')" :value="$teacher->speciality" col="col-md-6 mb-3" />
                    <x-input name="employer" :label="__('app.teachers.employer')" :value="$teacher->employer" col="col-md-6 mb-3" />
                    <x-input name="hourly_rate" type="number" step="0.01" :label="__('app.teachers.hourly_rate')" :value="$teacher->hourly_rate" col="col-md-6 mb-3"
                        :help="__('app.teachers.hourly_rate_hint', ['rate' => \App\Models\Setting::get('default_hourly_rate'), 'currency' => \App\Models\Setting::get('currency')])" />
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">3</span> {{ __('app.teachers.banking') }}</div>
                <div class="card-body row">
                    <x-input name="bank_name" :label="__('app.teachers.bank_name')" :value="$teacher->bank_name" col="col-md-5 mb-3" />
                    <x-input name="bank_account" :label="__('app.teachers.bank_account')" :value="$teacher->bank_account" col="col-md-7 mb-3" dir="ltr" />
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">4</span> {{ __('app.teachers.departments') }}</div>
                <div class="card-body">
                    <div class="form-text mb-2">{{ __('app.teachers.departments_hint') }}</div>
                    @forelse ($departments as $d)
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="departments[]" value="{{ $d->id }}" id="dep{{ $d->id }}" @checked(in_array($d->id, $selected))>
                            <label class="form-check-label" for="dep{{ $d->id }}"><span class="badge text-bg-light border">{{ $d->code }}</span> {{ $d->name }}</label>
                        </div>
                    @empty
                        <div class="text-muted small">{{ __('app.no_data') }} — <a href="{{ route('departments.create') }}">{{ __('app.departments.new') }}</a></div>
                    @endforelse
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">5</span> {{ __('app.status') }}</div>
                <div class="card-body">
                    <x-select name="status" :label="__('app.status')" :options="__('app.teachers.statuses')" :value="$teacher->status" required />
                    <x-input name="notes" type="textarea" :label="__('app.notes')" :value="$teacher->notes" col="mb-0" />
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-100"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </div>
    </div>
</form>
@endsection
