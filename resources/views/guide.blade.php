@extends('layouts.app')
@section('title', __('app.guide.title'))
@section('content')
@php
    $links = ['settings.edit', 'years.index', 'departments.index', 'programs.index', 'groups.index', 'courses.index', 'teachers.index', 'assignments.index', 'contracts.index'];
    $max = \App\Models\Setting::get('default_max_groups', 3);
@endphp
<x-page-header :title="__('app.guide.title')" icon="bi-signpost-split" />
<div class="card mb-3"><div class="card-body fs-6">{{ __('app.guide.intro') }}</div></div>

<div class="row g-3">
    <div class="col-lg-8">
        <h2 class="h5 fw-bold text-brand mb-3">{{ __('app.guide.workflow_title') }}</h2>
        @foreach (__('app.guide.steps') as $i => [$title, $text])
            <div class="card mb-2">
                <div class="card-body d-flex gap-3">
                    <div class="flex-shrink-0 rounded-circle bg-brand text-white d-grid fw-bold" style="width:40px;height:40px;place-items:center">{{ $i + 1 }}</div>
                    <div class="flex-grow-1">
                        <div class="fw-bold">{{ $title }}</div>
                        <div class="text-muted">{{ $text }}</div>
                    </div>
                    @if (! ($i === 0 && ! auth()->user()->isAdmin()))
                        <a href="{{ route($links[$i]) }}" class="btn btn-sm btn-outline-primary align-self-center text-nowrap">{{ __('app.view') }} <i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i></a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="col-lg-4">
        <div class="help-box p-3 position-sticky" style="top:80px">
            <div class="help-title mb-2"><i class="bi bi-shield-check"></i> {{ __('app.guide.rules_title') }}</div>
            <ul class="mb-0 ps-3">
                @foreach (__('app.guide.rules', ['max' => $max]) as $rule)<li class="mb-2">{{ str_replace(':max', $max, $rule) }}</li>@endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
