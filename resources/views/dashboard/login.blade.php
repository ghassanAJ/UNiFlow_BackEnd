<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dashboard.login_title') }} · UniFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body>
<div class="login-wrap">
    <section class="hero">
        <div class="brand">
            <div class="logo">U</div>
            <div>
                <strong>UniFlow</strong>
                <span style="color:#fff">Study</span>
            </div>
        </div>
        <h1>{{ __('dashboard.login_heading') }}</h1>
        <p>{{ __('dashboard.login_lead') }}</p>
        <ul>
            <li>{{ __('dashboard.login_point_people') }}</li>
            <li>{{ __('dashboard.login_point_content') }}</li>
            <li>{{ __('dashboard.login_point_community') }}</li>
        </ul>
    </section>
    <section class="login-card">
        <form class="login-box" method="POST" action="{{ route('dashboard.login.store') }}">
            @csrf
            <div style="margin-bottom:18px">@include('dashboard.partials.language')</div>
            <h2>{{ __('dashboard.login_submit_heading') }}</h2>
            <p class="hint">{{ __('dashboard.login_hint') }}</p>
            @if ($errors->any())
                <div class="alert danger">{{ $errors->first() }}</div>
            @endif
            <div class="field">
                <label for="email">{{ __('dashboard.email_full') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="password">{{ __('dashboard.password') }}</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <label class="check">
                <input type="checkbox" name="remember" value="1"> {{ __('dashboard.remember') }}
            </label>
            <div style="height:16px"></div>
            <button class="btn" type="submit" style="width:100%">{{ __('dashboard.enter') }}</button>
        </form>
    </section>
</div>
</body>
</html>
