@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('dashboard.nav_home') }}</h1>
        <p>{{ __('dashboard.home_lead') }}</p>
    </div>
</div>
<section class="stats">
    <a class="stat" href="{{ route('dashboard.colleges.index') }}"><span>{{ __('dashboard.nav_colleges') }}</span><strong>{{ $counts['colleges'] }}</strong></a>
    <a class="stat" href="{{ route('dashboard.specializations.index') }}"><span>{{ __('dashboard.nav_specializations') }}</span><strong>{{ $counts['specializations'] }}</strong></a>
    <a class="stat" href="{{ route('dashboard.teachers.index') }}"><span>{{ __('dashboard.nav_teachers') }}</span><strong>{{ $counts['teachers'] }}</strong></a>
    <a class="stat" href="{{ route('dashboard.students.index') }}"><span>{{ __('dashboard.nav_students') }}</span><strong>{{ $counts['students'] }}</strong></a>
    <a class="stat" href="{{ route('dashboard.courses.index') }}"><span>{{ __('dashboard.nav_courses') }}</span><strong>{{ $counts['courses'] }}</strong></a>
    <a class="stat" href="{{ route('dashboard.courses.index') }}"><span>{{ __('dashboard.available_courses') }}</span><strong>{{ $counts['available_courses'] }}</strong></a>
    <a class="stat" href="{{ route('dashboard.students.index') }}"><span>{{ __('dashboard.studying_now') }}</span><strong>{{ $counts['enrollments'] }}</strong></a>
    <a class="stat" href="{{ route('dashboard.announcements.index') }}"><span>{{ __('dashboard.nav_announcements') }}</span><strong>{{ $counts['announcements'] }}</strong></a>
</section>
<div class="grid-2">
    <section class="card">
        <h2>{{ __('dashboard.latest_courses') }}</h2>
        <table>
            <thead><tr><th>{{ __('dashboard.course') }}</th><th>{{ __('dashboard.teacher') }}</th><th>{{ __('dashboard.status') }}</th></tr></thead>
            <tbody>
            @forelse ($courses as $course)
                <tr>
                    <td><a href="{{ route('dashboard.courses.show', $course) }}">{{ $course->title }}</a></td>
                    <td>{{ $course->teacher->name ?? '—' }}</td>
                    <td><span class="badge {{ $course->status->value === 'available' ? 'green' : 'gray' }}">{{ $course->status->value === 'available' ? __('dashboard.available') : __('dashboard.unavailable') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="empty">{{ __('dashboard.no_courses') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2>{{ __('dashboard.nav_announcements') }}</h2>
        <table>
            <tbody>
            @forelse ($announcements as $announcement)
                <tr>
                    <td>
                        <b>{{ $announcement->title }}</b>
                        <div class="sub">{{ $announcement->published_at?->format('Y-m-d H:i') }}</div>
                    </td>
                </tr>
            @empty
                <tr><td class="empty">{{ __('dashboard.no_announcements') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
