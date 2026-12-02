@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $student ? __('dashboard.edit_student') : __('dashboard.new_student') }}</h1>
        <p>{{ $student ? __('dashboard.current_college', ['name' => $student->college->name ?? '—']) : __('dashboard.pick_college') }}</p>
    </div>
    <a class="btn-line" href="{{ route('dashboard.students.index') }}">{{ __('dashboard.back') }}</a>
</div>
<section class="panel">
    <form method="POST" action="{{ $student ? route('dashboard.students.update', $student) : route('dashboard.students.store') }}">
        @csrf
        @if ($student) @method('PUT') @endif
        <div class="form-grid">
            <div class="field"><label>{{ __('dashboard.name') }}</label><input name="name" value="{{ old('name', $student?->name ?? '') }}" required></div>
            <div class="field"><label>{{ __('dashboard.university_id') }}</label><input name="university_id" value="{{ old('university_id', $student?->user?->university_id ?? '') }}" required></div>
            <div class="field"><label>{{ __('dashboard.email') }}</label><input type="email" name="email" value="{{ old('email', $student?->email ?? '') }}" required></div>
            @unless ($student)
                <div class="field">
                    <label>{{ __('dashboard.college') }}</label>
                    <select name="college_id" required>
                        @foreach ($colleges as $college)
                            <option value="{{ $college->id }}" @selected((int) old('college_id') === $college->id)>{{ $college->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless
            <div class="field"><label>{{ __('dashboard.password') }} {{ $student ? __('dashboard.password_keep') : '' }}</label><input type="password" name="password" {{ $student ? '' : 'required' }}></div>
            <div class="field"><label>{{ __('dashboard.password_confirm') }}</label><input type="password" name="password_confirmation"></div>
        </div>
        <button class="btn" type="submit">{{ __('dashboard.save') }}</button>
    </form>
    @if ($student)
        <form method="POST" action="{{ route('dashboard.students.destroy', $student) }}" style="margin-top:16px" onsubmit="return confirm(@json(__('dashboard.confirm_delete_student')))">
            @csrf @method('DELETE')
            <button class="btn-danger" type="submit">{{ __('dashboard.delete_student') }}</button>
        </form>
    @endif
</section>
@endsection
