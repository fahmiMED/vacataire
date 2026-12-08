@props(['title', 'icon' => null, 'step' => null])
<div class="page-header">
    <h1>@if ($icon)<i class="bi {{ $icon }}"></i> @endif{{ $title }}
        @if ($step)<span class="badge rounded-pill text-bg-warning align-middle fs-6 ms-1">{{ __('app.step') }} {{ $step }}</span>@endif
    </h1>
    <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
</div>
