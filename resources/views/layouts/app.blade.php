@php
    $rtl = app()->getLocale() === 'ar';
    $currentSemester = \App\Models\Semester::current();
    $nav = [
        ['section' => null, 'items' => [
            ['dashboard', 'bi-speedometer2', 'nav.dashboard', null],
            ['guide', 'bi-signpost-split', 'nav.guide', null],
        ]],
        ['section' => 'nav.structure', 'items' => [
            ['years.index', 'bi-calendar3', 'nav.years', 2],
            ['departments.index', 'bi-buildings', 'nav.departments', 3],
            ['programs.index', 'bi-diagram-3', 'nav.programs', 4],
            ['groups.index', 'bi-people', 'nav.groups', 5],
            ['courses.index', 'bi-journal-bookmark', 'nav.courses', 6],
        ]],
        ['section' => 'nav.teaching', 'items' => [
            ['teachers.index', 'bi-person-badge', 'nav.teachers', 7],
            ['assignments.index', 'bi-link-45deg', 'nav.assignments', 8],
            ['coverage', 'bi-grid-3x3-gap', 'nav.coverage', null],
            ['exceptions.index', 'bi-sliders', 'nav.exceptions', null],
            ['incidents.index', 'bi-exclamation-triangle', 'nav.incidents', null],
            ['renewal.index', 'bi-arrow-repeat', 'nav.renewal', null],
            ['contracts.index', 'bi-file-earmark-text', 'nav.contracts', 9],
        ]],
    ];
    if (auth()->user()?->isAdmin()) {
        $nav[] = ['section' => 'nav.admin', 'items' => [
            ['settings.edit', 'bi-gear', 'nav.settings', 1],
            ['users.index', 'bi-person-gear', 'nav.users', null],
        ]];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ __('app.app_name') }}</title>
    <link rel="icon" href="{{ \App\Models\Setting::logoUrl() }}">
    <link rel="stylesheet" href="{{ asset($rtl ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
<aside class="app-sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="brand-box text-decoration-none">
        <img src="{{ \App\Models\Setting::logoUrl() }}" alt="logo">
        <div>
            <div class="t1">{{ __('app.app_name') }}</div>
            <div class="t2">{{ \Illuminate\Support\Str::limit(\App\Models\Setting::institutionName(), 48) }}</div>
        </div>
    </a>
    <nav class="pb-4">
        @foreach ($nav as $block)
            @if ($block['section'])<div class="nav-section">{{ __('app.'.$block['section']) }}</div>@else<div class="pt-2"></div>@endif
            @foreach ($block['items'] as [$route, $icon, $label, $step])
                @php $base = \Illuminate\Support\Str::beforeLast($route, '.'); @endphp
                <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($route, $base.'.*') ? 'active' : '' }}">
                    <i class="bi {{ $icon }}"></i> <span>{{ __('app.'.$label) }}</span>
                    @if ($step)<span class="step-no" title="{{ __('app.step') }} {{ $step }}">{{ $step }}</span>@endif
                </a>
            @endforeach
        @endforeach
    </nav>
</aside>

<div class="app-main">
    <header class="app-topbar">
        <button class="btn btn-sm btn-outline-secondary sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
        @if ($currentSemester)
            <span class="badge text-bg-light border"><i class="bi bi-calendar-check text-success"></i> {{ __('app.dashboard.current_semester') }} : <strong>{{ $currentSemester->label }}</strong></span>
        @endif
        <div class="ms-auto d-flex align-items-center gap-2">
            <div class="btn-group lang-switch" role="group" aria-label="{{ __('app.language') }}">
                @foreach (__('app.languages') as $code => $label)
                    <a href="{{ route('locale', $code) }}" class="btn btn-sm {{ app()->getLocale() === $code ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
                @endforeach
            </div>
            <div class="dropdown">
                <button class="btn btn-sm btn-light border dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text small text-muted">{{ __('app.users.roles.'.auth()->user()->role) }}</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> {{ __('app.nav.logout') }}</button></form></li>
                </ul>
            </div>
        </div>
    </header>

    <main class="app-content">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle"></i> {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-x-circle"></i> {{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif
        @if (session('skipped') && count(session('skipped')))
            <div class="alert alert-warning"><strong>{{ __('app.renewal.skipped') }} :</strong><ul class="mb-0">@foreach (session('skipped') as $s)<li>{{ $s }}</li>@endforeach</ul></div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
    // Confirmation avant suppression
    document.addEventListener('submit', e => {
        const msg = e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
    // Mémorise l'état (ouvert/fermé) des boîtes d'aide
    document.querySelectorAll('[data-help-key]').forEach(el => {
        const key = 'help-' + el.dataset.helpKey;
        try { if (localStorage.getItem(key) === 'closed') el.classList.remove('show'); } catch (e) {}
        el.addEventListener('hidden.bs.collapse', () => { try { localStorage.setItem(key, 'closed') } catch (e) {} });
        el.addEventListener('shown.bs.collapse', () => { try { localStorage.setItem(key, 'open') } catch (e) {} });
    });
</script>
@stack('scripts')
</body>
</html>
