@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('dashboard.nav_colleges') }}</h1>
        <p>{{ __('dashboard.colleges_lead') }}</p>
    </div>
</div>
<div class="grid-2">
    <section class="card">
        <table>
            <thead><tr><th>{{ __('dashboard.college') }}</th><th>{{ __('dashboard.students_count') }}</th><th>{{ __('dashboard.specializations_count') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($colleges as $college)
                <tr>
                    <td>{{ $college->name }}</td>
                    <td>{{ $college->students_count }}</td>
                    <td>{{ $college->specializations_count }}</td>
                    <td class="actions">
                        <a class="btn-soft small" href="{{ route('dashboard.colleges.index', ['edit' => $college->id]) }}">{{ __('dashboard.edit') }}</a>
                        <form method="POST" action="{{ route('dashboard.colleges.destroy', $college) }}" onsubmit="return confirm(@json(__('dashboard.confirm_delete_college')))">
                            @csrf @method('DELETE')
                            <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">{{ __('dashboard.no_colleges') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="panel">
        <h2>{{ $editing ? __('dashboard.edit_college') : __('dashboard.new_college') }}</h2>
        <form method="POST" action="{{ $editing ? route('dashboard.colleges.update', $editing) : route('dashboard.colleges.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="field">
                <label>{{ __('dashboard.college_name') }}</label>
                <input name="name" value="{{ old('name', $editing->name ?? '') }}" required>
            </div>
            <button class="btn" type="submit">{{ $editing ? __('dashboard.save') : __('dashboard.add') }}</button>
        </form>
    </section>
</div>
@endsection
