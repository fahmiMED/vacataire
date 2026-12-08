@props(['key'])
@php $steps = __('app.help.'.$key); @endphp
@if (is_array($steps))
<div class="help-box mb-3">
    <a class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none help-title" data-bs-toggle="collapse" href="#help-{{ $key }}" role="button">
        <i class="bi bi-lightbulb"></i> {{ __('app.help_toggle') }} <i class="bi bi-chevron-down ms-auto small"></i>
    </a>
    <div class="collapse show" id="help-{{ $key }}" data-help-key="{{ $key }}">
        <div class="px-3 pb-3"><ol>@foreach ($steps as $s)<li>{{ $s }}</li>@endforeach</ol></div>
    </div>
</div>
@endif
