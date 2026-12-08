@extends('layouts.app')
@section('title', __('app.nav.dashboard'))
@section('content')
<x-page-header :title="__('app.dashboard.welcome', ['name' => auth()->user()->name])" icon="bi-speedometer2">
    <a href="{{ route('guide') }}" class="btn btn-outline-primary"><i class="bi bi-signpost-split"></i> {{ __('app.nav.guide') }}</a>
</x-page-header>

@unless ($semester)
    <div class="alert alert-info"><i class="bi bi-info-circle"></i> {{ __('app.dashboard.no_semester') }}</div>
@endunless

<div class="row g-3 mb-3">
    @foreach ([
        ['active_teachers', $stats['teachers'], 'bi-person-badge', '#e7f0fb', '#1d4f86', route('teachers.index')],
        ['assignments', $stats['assignments'], 'bi-link-45deg', '#e9f7ef', '#0f6b3a', route('assignments.index')],
        ['vacant', $stats['vacant'], 'bi-exclamation-octagon', '#fdecec', '#b42318', route('coverage')],
        ['contracts', $stats['contracts'], 'bi-file-earmark-text', '#f6eedb', '#7a5a12', route('contracts.index')],
    ] as [$key, $value, $icon, $bg, $fg, $link])
        <div class="col-6 col-xl-3">
            <a href="{{ $link }}" class="card stat-card h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="icon" style="background: {{ $bg }}; color: {{ $fg }}"><i class="bi {{ $icon }}"></i></div>
                    <div><div class="value">{{ $value }}</div><div class="text-muted small">{{ __('app.dashboard.'.$key) }}</div></div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-list-check"></i> {{ __('app.dashboard.setup_title') }}</div>
            <div class="card-body">
                <p class="small text-muted">{{ __('app.dashboard.setup_intro') }}</p>
                @php $i = 1; @endphp
                @foreach ($setup as $key => [$done, $link])
                    @if ($key === 'settings' && ! auth()->user()->isAdmin()) @php $i++; @endphp @continue @endif
                    <a href="{{ $link }}" class="setup-step {{ $done ? 'done' : '' }}">
                        <span class="num">@if ($done)<i class="bi bi-check-lg"></i>@else{{ $i }}@endif</span>
                        <span>{{ __('app.setup_steps.'.$key) }}</span>
                        <i class="bi bi-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }} ms-auto text-muted small"></i>
                    </a>
                    @php $i++; @endphp
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-bell"></i> {{ __('app.dashboard.alerts') }}</div>
            <div class="list-group list-group-flush">
                @forelse ($alerts as [$level, $text, $link])
                    <a href="{{ $link }}" class="list-group-item list-group-item-action d-flex gap-2 align-items-start">
                        <i class="bi {{ $level === 'danger' ? 'bi-x-octagon text-danger' : ($level === 'warning' ? 'bi-exclamation-triangle text-warning' : 'bi-info-circle text-primary') }}"></i>
                        <span>{{ $text }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-muted">{{ __('app.dashboard.no_alerts') }}</div>
                @endforelse
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-buildings"></i> {{ __('app.dashboard.by_department') }}</div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr><th>{{ __('app.assignments.department') }}</th><th>{{ __('app.nav.teachers') }}</th><th>{{ __('app.nav.assignments') }}</th><th>{{ __('app.assignments.hours') }}</th></tr></thead>
                    <tbody>
                    @forelse ($byDepartment as $d)
                        <tr><td class="fw-semibold">{{ $d['name'] }}</td><td>{{ $d['teachers'] }}</td><td>{{ $d['assignments'] }}</td><td>{{ $d['hours'] }} {{ __('app.hours_unit') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">{{ __('app.no_data') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if (auth()->user()->canEdit())
        <div class="card">
            <div class="card-header"><i class="bi bi-lightning"></i> {{ __('app.dashboard.quick_actions') }}</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a href="{{ route('teachers.create') }}" class="btn btn-outline-primary"><i class="bi bi-person-plus"></i> {{ __('app.teachers.new') }}</a>
                <a href="{{ route('assignments.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-circle"></i> {{ __('app.assignments.new') }}</a>
                <a href="{{ route('renewal.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> {{ __('app.nav.renewal') }}</a>
                <a href="{{ route('contracts.index') }}" class="btn btn-gold"><i class="bi bi-file-earmark-plus"></i> {{ __('app.contracts.generate_missing') }}</a>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
