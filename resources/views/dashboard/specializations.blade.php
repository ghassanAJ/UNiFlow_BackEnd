@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('dashboard.nav_specializations') }}</h1>
        <p>{{ __('dashboard.specializations_lead') }}</p>
    </div>
</div>
<div class="grid-2">
    <section class="card">
        <table>
            <thead><tr><th>{{ __('dashboard.specialization') }}</th><th>{{ __('dashboard.college') }}</th><th>{{ __('dashboard.courses_count') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($specializations as $specialization)
                <tr>
                    <td>{{ $specialization->name }}</td>
                    <td>{{ $specialization->college->name }}</td>
                    <td>{{ $specialization->courses_count }}</td>
                    <td class="actions">
                        <a class="btn-soft small" href="{{ route('dashboard.specializations.index', ['edit' => $specialization->id]) }}">{{ __('dashboard.edit') }}</a>
                        <form method="POST" action="{{ route('dashboard.specializations.destroy', $specialization) }}" onsubmit="return confirm(@json(__('dashboard.confirm_delete_specialization')))">
                            @csrf @method('DELETE')
                            <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">{{ __('dashboard.no_specializations') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="panel">
        <h2>{{ $editing ? __('dashboard.edit_specialization') : __('dashboard.new_specialization') }}</h2>
        <form method="POST" action="{{ $editing ? route('dashboard.specializations.update', $editing) : route('dashboard.specializations.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="field">
                <label>{{ __('dashboard.college') }}</label>
                <select name="college_id" required>
                    @foreach ($colleges as $college)
                        <option value="{{ $college->id }}" @selected((int) old('college_id', $editing->college_id ?? 0) === $college->id)>{{ $college->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('dashboard.specialization_name') }}</label>
                <input name="name" value="{{ old('name', $editing->name ?? '') }}" required>
            </div>
            <button class="btn" type="submit">{{ $editing ? __('dashboard.save') : __('dashboard.add') }}</button>
        </form>
    </section>
</div>
@endsection
