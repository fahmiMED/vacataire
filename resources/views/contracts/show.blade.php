@extends('layouts.app')
@section('title', $contract->number)
@section('content')
@php $canEdit = auth()->user()->canEdit(); @endphp
<x-page-header :title="__('app.contracts.number').' '.$contract->number" icon="bi-file-earmark-text">
    <a href="{{ route('contracts.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
    <div class="btn-group">
        <a href="{{ route('contracts.print', $contract) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer"></i> {{ __('app.print') }}</a>
        <button class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown"></button>
        <ul class="dropdown-menu">@foreach (__('app.languages') as $k => $v)<li><a class="dropdown-item" target="_blank" href="{{ route('contracts.print', [$contract, 'lang' => $k]) }}">{{ $v }}</a></li>@endforeach</ul>
    </div>
</x-page-header>
<x-help key="contract_show" />
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5 text-muted fw-normal">{{ __('app.status') }}</dt><dd class="col-7"><x-status-badge :status="$contract->status" group="contracts" /></dd>
                    <dt class="col-5 text-muted fw-normal">{{ __('app.assignments.teacher') }}</dt><dd class="col-7"><a href="{{ route('teachers.show', $contract->teacher) }}">{{ $contract->teacher->full_name }}</a></dd>
                    <dt class="col-5 text-muted fw-normal">{{ __('app.semester') }}</dt><dd class="col-7">{{ $contract->semester->label }}</dd>
                    <dt class="col-5 text-muted fw-normal">{{ __('app.contracts.issued_on') }}</dt><dd class="col-7">{{ $contract->issued_on->format('d/m/Y') }}</dd>
                    <dt class="col-5 text-muted fw-normal">{{ __('app.contracts.total_hours') }}</dt><dd class="col-7">{{ $contract->total_hours }} {{ __('app.hours_unit') }}</dd>
                    <dt class="col-5 text-muted fw-normal">{{ __('app.contracts.total_amount') }}</dt><dd class="col-7 fw-bold">{{ \App\Support\Format::money($contract->total_amount, $contract->currency) }}</dd>
                    <dt class="col-5 text-muted fw-normal">{{ __('app.contracts.language') }}</dt><dd class="col-7">{{ __('app.languages.'.$contract->language) }}</dd>
                    @if ($contract->signed_on)<dt class="col-5 text-muted fw-normal">{{ __('app.contracts.signed_on') }}</dt><dd class="col-7">{{ $contract->signed_on->format('d/m/Y') }}</dd>@endif
                    @if ($contract->creator)<dt class="col-5 text-muted fw-normal">{{ __('app.incidents.reported_by') }}</dt><dd class="col-7">{{ $contract->creator->name }}</dd>@endif
                </dl>
                @if ($contract->notes)<div class="alert alert-light border small mt-3 mb-0">{{ $contract->notes }}</div>@endif
                @if ($contract->signed_file)<a href="{{ route('contracts.scan', $contract) }}" target="_blank" class="btn btn-outline-success w-100 mt-3"><i class="bi bi-paperclip"></i> {{ __('app.contracts.view_scan') }}</a>@endif
            </div>
        </div>
        @if ($canEdit && $contract->status !== 'cancelled')
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-pen"></i> {{ __('app.contracts.mark_signed') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('contracts.sign', $contract) }}" enctype="multipart/form-data">
                    @csrf
                    <x-input name="signed_on" type="date" :label="__('app.contracts.signed_on')" :value="$contract->signed_on?->format('Y-m-d') ?? now()->format('Y-m-d')" required />
                    <x-input name="signed_file" type="file" :label="__('app.contracts.signed_file')" accept=".pdf,.jpg,.jpeg,.png" />
                    <button class="btn btn-success w-100"><i class="bi bi-check2-circle"></i> {{ __('app.contracts.mark_signed') }}</button>
                </form>
                <form method="POST" action="{{ route('contracts.cancel', $contract) }}" class="mt-2" data-confirm="{{ __('app.confirm_delete') }}">@csrf
                    <button class="btn btn-outline-danger w-100 btn-sm"><i class="bi bi-x-circle"></i> {{ __('app.contracts.cancel_contract') }}</button>
                </form>
            </div>
        </div>
        @endif
        @if ($others->isNotEmpty())
        <div class="card">
            <div class="card-header"><i class="bi bi-archive"></i> {{ __('app.contracts.archive') }}</div>
            <ul class="list-group list-group-flush">
                @foreach ($others as $o)
                    <a href="{{ route('contracts.show', $o) }}" class="list-group-item list-group-item-action small d-flex"><span dir="ltr">{{ $o->number }}</span><span class="ms-auto"><x-status-badge :status="$o->status" group="contracts" /></span></a>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
    <div class="col-lg-8">
        <div class="card">
            <iframe src="{{ route('contracts.print', [$contract, 'embed' => 1]) }}" style="width:100%;height:1100px;border:0;border-radius:12px"></iframe>
        </div>
    </div>
</div>
@endsection
