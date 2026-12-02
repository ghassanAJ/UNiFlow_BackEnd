@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('dashboard.nav_teachers') }}</h1>
        <p>{{ __('dashboard.teachers_lead') }}</p>
    </div>
    <a class="btn" href="{{ route('dashboard.teachers.create') }}">{{ __('dashboard.new_teacher') }}</a>
</div>
<section class="card">
    <table>
        <thead><tr><th>{{ __('dashboard.name') }}</th><th>{{ __('dashboard.number') }}</th><th>{{ __('dashboard.email') }}</th><th>{{ __('dashboard.phone') }}</th><th>{{ __('dashboard.courses_count') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($teachers as $teacher)
            <tr>
                <td>{{ $teacher->name }}</td>
                <td>{{ $teacher->user->university_id }}</td>
                <td>{{ $teacher->email }}</td>
                <td>{{ $teacher->phone ?: '—' }}</td>
                <td>{{ $teacher->courses_count }}</td>
                <td class="actions">
                    <a class="btn-soft small" href="{{ route('dashboard.teachers.edit', $teacher) }}">{{ __('dashboard.edit') }}</a>
                    <form method="POST" action="{{ route('dashboard.teachers.destroy', $teacher) }}" onsubmit="return confirm(@json(__('dashboard.confirm_delete_teacher')))">
                        @csrf @method('DELETE')
                        <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">{{ __('dashboard.no_teachers') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection
