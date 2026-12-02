@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $course ? __('dashboard.edit_course') : __('dashboard.new_course') }}</h1>
        <p>{{ __('dashboard.course_permissions') }}</p>
    </div>
    <a class="btn-line" href="{{ route('dashboard.courses.index') }}">{{ __('dashboard.back') }}</a>
</div>
<section class="panel">
    <form method="POST" action="{{ $course ? route('dashboard.courses.update', $course) : route('dashboard.courses.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($course) @method('PUT') @endif
        <div class="form-grid">
            <div class="field full"><label>{{ __('dashboard.course_name') }}</label><input name="title" value="{{ old('title', $course?->title ?? '') }}" required></div>
            <div class="field full"><label>{{ __('dashboard.description') }}</label><textarea name="description">{{ old('description', $course?->description ?? '') }}</textarea></div>
            <div class="field">
                <label>{{ __('dashboard.teacher') }}</label>
                <select name="teacher_id" required>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $course?->teacher_id ?? 0) === $teacher->id)>{{ $teacher->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('dashboard.specialization') }}</label>
                <select name="specialization_id" required>
                    @foreach ($specializations as $specialization)
                        <option value="{{ $specialization->id }}" @selected((int) old('specialization_id', $course?->specialization_id ?? 0) === $specialization->id)>{{ $specialization->college->name }} — {{ $specialization->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('dashboard.status') }}</label>
                <select name="status">
                    <option value="available" @selected(old('status', $course?->status?->value ?? 'available') === 'available')>{{ __('dashboard.available') }}</option>
                    <option value="unavailable" @selected(old('status', $course?->status?->value ?? '') === 'unavailable')>{{ __('dashboard.unavailable') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('dashboard.type') }}</label>
                <select name="type">
                    <option value="theoretical" @selected(old('type', $course?->type?->value ?? 'theoretical') === 'theoretical')>{{ __('dashboard.theoretical') }}</option>
                    <option value="practical" @selected(old('type', $course?->type?->value ?? '') === 'practical')>{{ __('dashboard.practical') }}</option>
                </select>
            </div>
            <div class="field full"><label>{{ __('dashboard.course_image') }}</label><input type="file" name="image" accept="image/*"></div>
        </div>
        <button class="btn" type="submit">{{ __('dashboard.save') }}</button>
    </form>
    @if ($course)
        <form method="POST" action="{{ route('dashboard.courses.destroy', $course) }}" style="margin-top:16px" onsubmit="return confirm(@json(__('dashboard.confirm_delete_course')))">
            @csrf @method('DELETE')
            <button class="btn-danger" type="submit">{{ __('dashboard.delete_course') }}</button>
        </form>
    @endif
</section>
@endsection
