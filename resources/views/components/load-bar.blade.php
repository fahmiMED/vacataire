@props(['count', 'max'])
@php $pct = $max ? min(100, round($count / $max * 100)) : 0; $color = $count > $max ? '#d92d20' : ($count == $max ? '#f79009' : '#12b76a'); @endphp
<div class="d-flex align-items-center gap-2">
    <div class="load-bar flex-grow-1"><span style="width: {{ $pct }}%; background: {{ $color }}"></span></div>
    <small class="fw-semibold text-nowrap" style="color: {{ $color }}">{{ $count }}/{{ $max }}</small>
</div>
