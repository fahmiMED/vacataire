@props(['action', 'label' => null])
<form method="POST" action="{{ $action }}" class="d-inline" data-confirm="{{ __('app.confirm_delete') }}">
    @csrf @method('DELETE')
    <button class="btn btn-sm btn-outline-danger" title="{{ __('app.delete') }}"><i class="bi bi-trash"></i>@if ($label) {{ $label }}@endif</button>
</form>
