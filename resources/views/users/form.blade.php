@extends('layouts.app')
@section('title', __('app.users.title'))
@section('content')
<x-page-header :title="$user->exists ? __('app.edit').' : '.$user->name : __('app.users.new')" icon="bi-person-gear">
    <a href="{{ route('users.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
</x-page-header>
<x-help key="users" />
<div class="card" style="max-width:720px">
    <div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
            @csrf @if ($user->exists) @method('PUT') @endif
            <div class="row">
                <x-input name="name" :label="__('app.name')" :value="$user->name" required col="col-md-6 mb-3" />
                <x-input name="email" type="email" :label="__('app.email')" :value="$user->email" required col="col-md-6 mb-3" dir="ltr" />
                <x-input name="password" type="password" :label="__('app.password')" :required="! $user->exists" col="col-md-6 mb-3" :help="$user->exists ? __('app.users.password_hint') : null" autocomplete="new-password" />
                <x-input name="password_confirmation" type="password" :label="__('app.password_confirmation')" col="col-md-6 mb-3" autocomplete="new-password" />
                <x-select name="role" :label="__('app.users.role')" :options="__('app.users.roles')" :value="$user->role" required col="col-md-6 mb-3" />
                <x-select name="locale" :label="__('app.language')" :options="__('app.languages')" :value="$user->locale" required col="col-md-6 mb-3" />
            </div>
            <div class="form-check mb-3">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" @checked(old('is_active', $user->is_active))>
                <label class="form-check-label" for="act">{{ __('app.users.active') }}</label>
            </div>
            <button class="btn btn-primary"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </form>
    </div>
</div>
@endsection
