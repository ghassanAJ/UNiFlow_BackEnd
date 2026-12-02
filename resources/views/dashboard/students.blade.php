@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('dashboard.nav_students') }}</h1>
        <p>{{ __('dashboard.students_lead') }}</p>
    </div>
    <a class="btn" href="{{ route('dashboard.students.create') }}">{{ __('dashboard.new_student') }}</a>
</div>
<form class="search" method="GET" action="{{ route('dashboard.students.index') }}" style="margin-bottom:16px">
    <input name="q" value="{{ $q }}" placeholder="{{ __('dashboard.search_students') }}">
    <button class="btn" type="submit">{{ __('dashboard.search') }}</button>
</form>
<section class="card">
    <table>
        <thead><tr><th>{{ __('dashboard.name') }}</th><th>{{ __('dashboard.number') }}</th><th>{{ __('dashboard.email') }}</th><th>{{ __('dashboard.college') }}</th><th>{{ __('dashboard.enrollments') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($students as $student)
            <tr>
                <td><a href="{{ route('dashboard.students.show', $student) }}">{{ $student->name }}</a></td>
                <td>{{ $student->user->university_id }}</td>
                <td>{{ $student->email }}</td>
                <td>{{ $student->college->name ?? '—' }}</td>
                <td>{{ $student->enrollments_count }}</td>
                <td class="actions">
                    <a class="btn-soft small" href="{{ route('dashboard.students.show', $student) }}">{{ __('dashboard.details') }}</a>
                    <a class="btn-line small" href="{{ route('dashboard.students.edit', $student) }}">{{ __('dashboard.edit') }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">{{ __('dashboard.no_students') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection
