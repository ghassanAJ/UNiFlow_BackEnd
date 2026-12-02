<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dashboard.title') }} · UniFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="logo">U</div>
            <div>
                <strong>UniFlow</strong>
                <span>{{ __('dashboard.brand') }}</span>
            </div>
        </div>
        <nav class="nav">
            <a href="{{ route('dashboard.home') }}" class="{{ request()->routeIs('dashboard.home') ? 'active' : '' }}">{{ __('dashboard.nav_home') }}</a>
            <a href="{{ route('dashboard.colleges.index') }}" class="{{ request()->routeIs('dashboard.colleges.*') ? 'active' : '' }}">{{ __('dashboard.nav_colleges') }}</a>
            <a href="{{ route('dashboard.specializations.index') }}" class="{{ request()->routeIs('dashboard.specializations.*') ? 'active' : '' }}">{{ __('dashboard.nav_specializations') }}</a>
            <a href="{{ route('dashboard.teachers.index') }}" class="{{ request()->routeIs('dashboard.teachers.*') ? 'active' : '' }}">{{ __('dashboard.nav_teachers') }}</a>
            <a href="{{ route('dashboard.students.index') }}" class="{{ request()->routeIs('dashboard.students.*') ? 'active' : '' }}">{{ __('dashboard.nav_students') }}</a>
            <a href="{{ route('dashboard.courses.index') }}" class="{{ request()->routeIs('dashboard.courses.*') || request()->routeIs('dashboard.chapters.*') ? 'active' : '' }}">{{ __('dashboard.nav_courses') }}</a>
            <a href="{{ route('dashboard.announcements.index') }}" class="{{ request()->routeIs('dashboard.announcements.*') ? 'active' : '' }}">{{ __('dashboard.nav_announcements') }}</a>
        </nav>
    </aside>
    <div class="main">
        <header class="topbar">
            <div class="who">{{ __('dashboard.welcome') }} <b>{{ auth()->user()->name }}</b></div>
            <div class="top-actions">
                @include('dashboard.partials.language')
                <form method="POST" action="{{ route('dashboard.logout') }}">
                    @csrf
                    <button class="btn-line" type="submit">{{ __('dashboard.logout') }}</button>
                </form>
            </div>
        </header>
        <div class="content">
            @if (session('status'))
                <div class="alert success">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
