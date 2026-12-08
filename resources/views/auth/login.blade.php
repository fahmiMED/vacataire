@php $rtl = app()->getLocale() === 'ar'; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.login') }} · {{ __('app.app_name') }}</title>
    <link rel="stylesheet" href="{{ asset($rtl ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="login-wrap p-3">
    <div class="card login-card shadow-lg border-0">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ \App\Models\Setting::logoUrl() }}" alt="logo" style="height:84px" class="mb-3">
                <h1 class="h5 fw-bold text-brand mb-1">{{ \App\Models\Setting::institutionName() }}</h1>
                <div class="text-muted small">{{ __('app.app_tagline') }}</div>
            </div>
            <div class="d-flex justify-content-center gap-1 mb-4">
                @foreach (__('app.languages') as $code => $label)
                    <a href="{{ route('locale', $code) }}" class="btn btn-sm {{ app()->getLocale() === $code ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
                @endforeach
            </div>
            <p class="text-center fw-semibold">{{ __('app.login_title') }}</p>
            @if ($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">{{ __('app.email') }}</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg" required autofocus dir="ltr">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('app.password') }}</label>
                    <input type="password" name="password" class="form-control form-control-lg" required dir="ltr">
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">{{ __('app.remember_me') }}</label>
                </div>
                <button class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right"></i> {{ __('app.login_button') }}</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
