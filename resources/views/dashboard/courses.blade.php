@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('dashboard.nav_courses') }}</h1>
        <p>{{ __('dashboard.courses_lead') }}</p>
    </div>
    <a class="btn" href="{{ route('dashboard.courses.create') }}">{{ __('dashboard.new_course') }}</a>
</div>
<form class="search" method="GET" action="{{ route('dashboard.courses.index') }}" style="margin-bottom:16px">
    <input name="q" value="{{ $q }}" placeholder="{{ __('dashboard.search_courses') }}">
    <button class="btn" type="submit">{{ __('dashboard.search') }}</button>
</form>
<section class="card">
    <table>
        <thead><tr><th>{{ __('dashboard.course') }}</th><th>{{ __('dashboard.specialization') }}</th><th>{{ __('dashboard.teacher') }}</th><th>{{ __('dashboard.type') }}</th><th>{{ __('dashboard.status') }}</th><th>{{ __('dashboard.rating') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($courses as $course)
            <tr>
                <td><a href="{{ route('dashboard.courses.show', $course) }}">{{ $course->title }}</a></td>
                <td>{{ $course->specialization->name }}</td>
                <td>{{ $course->teacher->name }}</td>
                <td>{{ $course->type->value === 'practical' ? __('dashboard.practical') : __('dashboard.theoretical') }}</td>
                <td><span class="badge {{ $course->status->value === 'available' ? 'green' : 'gray' }}">{{ $course->status->value === 'available' ? __('dashboard.available') : __('dashboard.unavailable') }}</span></td>
                <td>{{ $course->average_rating === null ? '—' : $course->average_rating }}</td>
                <td><a class="btn-soft small" href="{{ route('dashboard.courses.show', $course) }}">{{ __('dashboard.manage') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">{{ __('dashboard.no_courses') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection
