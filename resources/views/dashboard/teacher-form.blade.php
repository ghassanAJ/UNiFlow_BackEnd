@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $teacher ? __('dashboard.edit_teacher') : __('dashboard.new_teacher') }}</h1>
        <p>{{ __('dashboard.password_rule') }}</p>
    </div>
    <a class="btn-line" href="{{ route('dashboard.teachers.index') }}">{{ __('dashboard.back') }}</a>
</div>
<section class="panel">
    <form method="POST" action="{{ $teacher ? route('dashboard.teachers.update', $teacher) : route('dashboard.teachers.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($teacher) @method('PUT') @endif
        <div class="form-grid">
            <div class="field"><label>{{ __('dashboard.name') }}</label><input name="name" value="{{ old('name', $teacher?->name ?? '') }}" required></div>
            <div class="field"><label>{{ __('dashboard.university_id') }}</label><input name="university_id" value="{{ old('university_id', $teacher?->user?->university_id ?? '') }}" required></div>
            <div class="field"><label>{{ __('dashboard.email') }}</label><input type="email" name="email" value="{{ old('email', $teacher?->email ?? '') }}" required></div>
            <div class="field"><label>{{ __('dashboard.phone') }}</label><input name="phone" value="{{ old('phone', $teacher?->phone ?? '') }}"></div>
            <div class="field full"><label>{{ __('dashboard.teacher_photo') }}</label><input type="file" name="photo" accept="image/*"></div>
            <div class="field"><label>{{ __('dashboard.password') }} {{ $teacher ? __('dashboard.password_keep') : '' }}</label><input type="password" name="password" {{ $teacher ? '' : 'required' }}></div>
            <div class="field"><label>{{ __('dashboard.password_confirm') }}</label><input type="password" name="password_confirmation"></div>
        </div>
        <button class="btn" type="submit">{{ __('dashboard.save') }}</button>
    </form>
</section>
@endsection
