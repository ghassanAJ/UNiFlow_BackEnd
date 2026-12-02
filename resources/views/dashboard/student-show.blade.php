@extends('dashboard.layout')

@php
    $statusLabel = [
        'studying' => __('dashboard.studying'),
        'passed' => __('dashboard.passed'),
        'withdrawn' => __('dashboard.withdrawn'),
    ];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $student->name }}</h1>
        <p>{{ $student->user->university_id }} · {{ $student->email }} · {{ $student->college->name ?? __('dashboard.no_college') }}</p>
    </div>
    <a class="btn" href="{{ route('dashboard.students.edit', $student) }}">{{ __('dashboard.edit_profile') }}</a>
</div>
<div class="grid-2">
    <section class="card">
        <h2>{{ __('dashboard.enrollments') }}</h2>
        <table>
            <thead><tr><th>{{ __('dashboard.course') }}</th><th>{{ __('dashboard.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($student->enrollments as $enrollment)
                <tr>
                    <td>{{ $enrollment->course->title }}</td>
                    <td><span class="badge">{{ $statusLabel[$enrollment->status->value] ?? $enrollment->status->value }}</span></td>
                    <td>
                        <form method="POST" action="{{ route('dashboard.students.enrollments.update', [$student, $enrollment]) }}" class="actions">
                            @csrf @method('PUT')
                            <select name="status">
                                @foreach ($statusLabel as $value => $label)
                                    <option value="{{ $value }}" @selected($enrollment->status->value === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button class="btn small" type="submit">{{ __('dashboard.save') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="empty">{{ __('dashboard.no_enrollments') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="panel">
        <h2>{{ __('dashboard.semester_program') }}</h2>
        @forelse ($program as $item)
            <div class="actions" style="margin-bottom:10px">
                <span>{{ __('dashboard.semester_item', ['semester' => $item->semester, 'course' => $item->course->title]) }}</span>
                <form method="POST" action="{{ route('dashboard.students.program.destroy', [$student, $item]) }}" onsubmit="return confirm(@json(__('dashboard.confirm_remove_program')))">
                    @csrf @method('DELETE')
                    <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                </form>
            </div>
        @empty
            <p class="empty">{{ __('dashboard.empty_program') }}</p>
        @endforelse
        <form method="POST" action="{{ route('dashboard.students.program.store', $student) }}">
            @csrf
            <div class="field">
                <label>{{ __('dashboard.semester') }}</label>
                <input type="number" name="semester" min="1" max="12" value="{{ old('semester', 1) }}" required>
            </div>
            <div class="field">
                <label>{{ __('dashboard.college_course') }}</label>
                <select name="course_id" required>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}">{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn" type="submit">{{ __('dashboard.add_and_enroll') }}</button>
        </form>
    </section>
</div>
@endsection
