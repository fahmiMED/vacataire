@props(['status', 'group'])
<span class="badge badge-soft badge-{{ $status }}">{{ __('app.'.$group.'.statuses.'.$status) }}</span>
