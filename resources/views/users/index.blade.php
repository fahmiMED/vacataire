@extends('layouts.app')
@section('title', __('app.users.title'))
@section('content')
<x-page-header :title="__('app.users.title')" icon="bi-person-gear">
    <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('app.users.new') }}</a>
</x-page-header>
<x-help key="users" />
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('app.name') }}</th><th>{{ __('app.email') }}</th><th>{{ __('app.users.role') }}</th><th>{{ __('app.language') }}</th><th>{{ __('app.status') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td class="fw-semibold">{{ $u->name }}</td><td dir="ltr" class="text-start">{{ $u->email }}</td>
                    <td>{{ __('app.users.roles.'.$u->role) }}</td><td>{{ __('app.languages.'.$u->locale) }}</td>
                    <td>@if ($u->is_active)<span class="badge badge-soft badge-active">{{ __('app.users.active') }}</span>@else<span class="badge badge-soft badge-inactive">—</span>@endif</td>
                    <td class="text-end"><a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        @unless ($u->is(auth()->user()))<x-delete-button :action="route('users.destroy', $u)" />@endunless</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
