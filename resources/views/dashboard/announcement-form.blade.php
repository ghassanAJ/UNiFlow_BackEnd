@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $announcement ? __('dashboard.edit_announcement') : __('dashboard.new_announcement') }}</h1>
        <p>{{ __('dashboard.announcement_lead') }}</p>
    </div>
    <a class="btn-line" href="{{ route('dashboard.announcements.index') }}">{{ __('dashboard.back') }}</a>
</div>
<section class="panel">
    <form method="POST" action="{{ $announcement ? route('dashboard.announcements.update', $announcement) : route('dashboard.announcements.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($announcement) @method('PUT') @endif
        <div class="form-grid">
            <div class="field full"><label>{{ __('dashboard.title_field') }}</label><input name="title" value="{{ old('title', $announcement?->title ?? '') }}" required></div>
            <div class="field full"><label>{{ __('dashboard.description') }}</label><textarea name="description" required>{{ old('description', $announcement?->description ?? '') }}</textarea></div>
            <div class="field"><label>{{ __('dashboard.announcement_image') }} {{ $announcement ? __('dashboard.keep_image') : '' }}</label><input type="file" name="image" accept="image/*" {{ $announcement ? '' : 'required' }}></div>
            <div class="field"><label>{{ __('dashboard.published_at') }}</label><input type="datetime-local" name="published_at" value="{{ old('published_at', $announcement?->published_at?->format('Y-m-d\TH:i')) }}" required></div>
        </div>
        <button class="btn" type="submit">{{ __('dashboard.save') }}</button>
    </form>
</section>
@endsection
