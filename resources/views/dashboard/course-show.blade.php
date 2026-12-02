@extends('dashboard.layout')

@php
    $activeForm = old('_form');
    $field = function (string $form, string $name, string $fallback = '') use ($activeForm) {
        return $activeForm === $form ? old($name, $fallback) : $fallback;
    };
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $course->title }}</h1>
        <p>{{ $course->specialization->college->name }} · {{ $course->specialization->name }} · {{ $course->teacher->name }} · {{ $course->status->value === 'available' ? __('dashboard.available') : __('dashboard.unavailable') }} · {{ $course->type->value === 'practical' ? __('dashboard.practical') : __('dashboard.theoretical') }}</p>
    </div>
    <a class="btn" href="{{ route('dashboard.courses.edit', $course) }}">{{ __('dashboard.edit_course') }}</a>
</div>

<section class="panel" style="margin-bottom:16px">
    <h2>{{ __('dashboard.new_lecture') }}</h2>
    <form method="POST" action="{{ route('dashboard.chapters.store', $course) }}">
        @csrf
        <input type="hidden" name="_form" value="chapter-new">
        <div class="form-grid">
            <div class="field"><label>{{ __('dashboard.title_field') }}</label><input name="title" value="{{ $field('chapter-new', 'title') }}" required></div>
            <div class="field"><label>{{ __('dashboard.lecture_number') }}</label><input type="number" min="1" name="sort_order" value="{{ $field('chapter-new', 'sort_order', '1') }}" required></div>
            <div class="field full"><label>{{ __('dashboard.description') }}</label><textarea name="description" required>{{ $field('chapter-new', 'description') }}</textarea></div>
        </div>
        <button class="btn" type="submit">{{ __('dashboard.add_lecture') }}</button>
    </form>
</section>

@forelse ($course->chapters as $chapter)
    @php $chapterForm = 'chapter-'.$chapter->id; @endphp
    <article class="lecture">
        <form method="POST" action="{{ route('dashboard.chapters.update', $chapter) }}">
            @csrf @method('PUT')
            <input type="hidden" name="_form" value="{{ $chapterForm }}">
            <div class="form-grid">
                <div class="field"><label>{{ __('dashboard.lecture_title') }}</label><input name="title" value="{{ $field($chapterForm, 'title', $chapter->title) }}" required></div>
                <div class="field"><label>{{ __('dashboard.number') }}</label><input type="number" min="1" name="sort_order" value="{{ $field($chapterForm, 'sort_order', (string) $chapter->sort_order) }}" required></div>
                <div class="field full"><label>{{ __('dashboard.description') }}</label><textarea name="description" required>{{ $field($chapterForm, 'description', $chapter->description) }}</textarea></div>
            </div>
            <div class="actions">
                <button class="btn small" type="submit">{{ __('dashboard.save_lecture') }}</button>
            </div>
        </form>
        <form method="POST" action="{{ route('dashboard.chapters.destroy', $chapter) }}" style="margin-top:8px" onsubmit="return confirm(@json(__('dashboard.confirm_delete_lecture')))">
            @csrf @method('DELETE')
            <button class="btn-danger small" type="submit">{{ __('dashboard.delete_lecture') }}</button>
        </form>

        <div class="split" style="margin-top:14px">
            <div class="mini">
                <h4>{{ __('dashboard.videos') }}</h4>
                <ul>
                    @foreach ($chapter->videos as $video)
                        <li>
                            <span>{{ $video->sort_order }}. {{ $video->title }}</span>
                            <form method="POST" action="{{ route('dashboard.videos.destroy', $video) }}">
                                @csrf @method('DELETE')
                                <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                @php $videoForm = 'video-'.$chapter->id; @endphp
                <form class="stack" method="POST" action="{{ route('dashboard.videos.store', $chapter) }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_form" value="{{ $videoForm }}">
                    <input name="title" placeholder="{{ __('dashboard.video_title') }}" value="{{ $field($videoForm, 'title') }}" required>
                    <input type="file" name="file" accept="video/mp4,video/webm,video/quicktime,.mkv,.avi" required>
                    <input type="number" min="1" name="sort_order" value="{{ $field($videoForm, 'sort_order', '1') }}" required>
                    <button class="btn small" type="submit">{{ __('dashboard.upload_video') }}</button>
                </form>
            </div>
            <div class="mini">
                <h4>{{ __('dashboard.files') }}</h4>
                <ul>
                    @foreach ($chapter->files as $file)
                        <li>
                            <span>{{ $file->title }} ({{ $file->type->value }})</span>
                            <form method="POST" action="{{ route('dashboard.files.destroy', $file) }}">
                                @csrf @method('DELETE')
                                <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                @php $fileForm = 'file-'.$chapter->id; @endphp
                <form class="stack" method="POST" action="{{ route('dashboard.files.store', $chapter) }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_form" value="{{ $fileForm }}">
                    <input name="title" placeholder="{{ __('dashboard.file_title') }}" value="{{ $field($fileForm, 'title') }}" required>
                    <select name="type">
                        <option value="pdf">PDF</option>
                        <option value="powerpoint">PowerPoint</option>
                    </select>
                    <input type="file" name="file" accept=".pdf,.ppt,.pptx" required>
                    <button class="btn small" type="submit">{{ __('dashboard.upload_file') }}</button>
                </form>
            </div>
            <div class="mini">
                <h4>{{ __('dashboard.quiz') }}</h4>
                @if ($chapter->quiz)
                    @php $quizForm = 'quiz-'.$chapter->id; @endphp
                    <form class="stack" method="POST" action="{{ route('dashboard.quizzes.update', $chapter->quiz) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="_form" value="{{ $quizForm }}">
                        <input name="title" value="{{ $field($quizForm, 'title', $chapter->quiz->title) }}" required>
                        <input type="number" name="duration_minutes" min="1" max="600" value="{{ $field($quizForm, 'duration_minutes', (string) $chapter->quiz->duration_minutes) }}" required>
                        <input type="number" name="full_mark" min="1" max="1000" value="{{ $field($quizForm, 'full_mark', (string) $chapter->quiz->full_mark) }}" required>
                        <input type="number" name="questions_count" min="1" max="200" value="{{ $field($quizForm, 'questions_count', (string) $chapter->quiz->questions_count) }}" required>
                        <button class="btn small" type="submit">{{ __('dashboard.save_quiz') }}</button>
                    </form>
                    <form method="POST" action="{{ route('dashboard.quizzes.destroy', $chapter->quiz) }}" style="margin-top:8px">
                        @csrf @method('DELETE')
                        <button class="btn-danger small" type="submit">{{ __('dashboard.delete_quiz') }}</button>
                    </form>
                    <p class="sub">{{ __('dashboard.quiz_note') }}</p>
                @else
                    @php $quizForm = 'quiz-new-'.$chapter->id; @endphp
                    <form class="stack" method="POST" action="{{ route('dashboard.quizzes.store', $chapter) }}">
                        @csrf
                        <input type="hidden" name="_form" value="{{ $quizForm }}">
                        <input name="title" placeholder="{{ __('dashboard.quiz_title') }}" value="{{ $field($quizForm, 'title') }}" required>
                        <input type="number" name="duration_minutes" min="1" max="600" placeholder="{{ __('dashboard.duration') }}" value="{{ $field($quizForm, 'duration_minutes') }}" required>
                        <input type="number" name="full_mark" min="1" max="1000" placeholder="{{ __('dashboard.mark') }}" value="{{ $field($quizForm, 'full_mark') }}" required>
                        <input type="number" name="questions_count" min="1" max="200" placeholder="{{ __('dashboard.questions_count') }}" value="{{ $field($quizForm, 'questions_count') }}" required>
                        <button class="btn small" type="submit">{{ __('dashboard.add_quiz') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </article>
@empty
    <p class="empty">{{ __('dashboard.no_lectures') }}</p>
@endforelse

<div class="grid-2">
    <section class="card">
        <h2>{{ __('dashboard.reviews_average', ['average' => $course->average_rating === null ? __('dashboard.no_average') : $course->average_rating]) }}</h2>
        <table>
            <thead><tr><th>{{ __('dashboard.student') }}</th><th>{{ __('dashboard.rating') }}</th><th>{{ __('dashboard.opinion') }}</th></tr></thead>
            <tbody>
            @forelse ($course->reviews as $review)
                <tr>
                    <td>{{ $review->student->studentProfile->name ?? $review->student->name }}</td>
                    <td>{{ $review->rating }}/5</td>
                    <td>{{ $review->message }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="empty">{{ __('dashboard.no_reviews') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="card">
        <h2>{{ __('dashboard.course_chat') }}</h2>
        <table>
            <thead><tr><th>{{ __('dashboard.sender') }}</th><th>{{ __('dashboard.message') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($course->messages->sortBy('id') as $message)
                <tr>
                    <td>{{ $message->sender->studentProfile->name ?? $message->sender->teacherProfile->name ?? $message->sender->name }}</td>
                    <td>{{ $message->body }}<div class="sub">{{ $message->created_at?->format('Y-m-d H:i') }}</div></td>
                    <td>
                        <form method="POST" action="{{ route('dashboard.messages.destroy', [$course, $message]) }}">
                            @csrf @method('DELETE')
                            <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="empty">{{ __('dashboard.no_messages') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
