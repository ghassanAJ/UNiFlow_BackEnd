<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ChapterFileType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChapterRequest;
use App\Http\Requests\CourseRequest;
use App\Http\Requests\QuizRequest;
use App\Http\Requests\StorePdfFileRequest;
use App\Http\Requests\StoreVideoRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\CourseMessage;
use App\Models\PdfFile;
use App\Models\Quiz;
use App\Models\Specialization;
use App\Models\Teacher;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CoursePageController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());

        $courses = Course::query()
            ->with(['teacher', 'specialization.college'])
            ->withCount('enrollments')
            ->when($term !== '', fn ($query) => $query->where('title', 'like', '%'.$term.'%'))
            ->orderBy('title')
            ->get();

        return view('dashboard.courses', [
            'courses' => $courses,
            'q' => $term,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.course-form', [
            'course' => null,
            'teachers' => Teacher::query()->orderBy('name')->get(),
            'specializations' => Specialization::query()->with('college')->orderBy('name')->get(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = Course::query()->create($this->courseAttributes($request));

        return redirect()->route('dashboard.courses.show', $course)->with('status', __('dashboard.added_course'));
    }

    public function show(Course $course): View
    {
        $course->load([
            'teacher',
            'specialization.college',
            'chapters.videos',
            'chapters.files',
            'chapters.quiz',
            'reviews.student.studentProfile',
            'messages.sender.studentProfile',
            'messages.sender.teacherProfile',
        ]);

        return view('dashboard.course-show', ['course' => $course]);
    }

    public function edit(Course $course): View
    {
        return view('dashboard.course-form', [
            'course' => $course,
            'teachers' => Teacher::query()->orderBy('name')->get(),
            'specializations' => Specialization::query()->with('college')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($this->courseAttributes($request));

        return redirect()->route('dashboard.courses.show', $course)->with('status', __('dashboard.updated_course'));
    }

    public function destroy(Course $course): RedirectResponse
    {
        $course->delete();

        return redirect()->route('dashboard.courses.index')->with('status', __('dashboard.deleted_course'));
    }

    public function storeChapter(ChapterRequest $request, Course $course): RedirectResponse
    {
        $course->chapters()->create($request->validated());

        return back()->with('status', __('dashboard.added_lecture'));
    }

    public function updateChapter(ChapterRequest $request, Chapter $chapter): RedirectResponse
    {
        $chapter->update($request->validated());

        return back()->with('status', __('dashboard.updated_lecture'));
    }

    public function destroyChapter(Chapter $chapter): RedirectResponse
    {
        $chapter->delete();

        return back()->with('status', __('dashboard.deleted_lecture'));
    }

    public function storeVideo(StoreVideoRequest $request, Chapter $chapter): RedirectResponse
    {
        $path = $request->file('file')->store(
            "courses/{$chapter->course_id}/chapters/{$chapter->id}/videos",
            'public',
        );

        $chapter->videos()->create([
            'title' => $request->string('title')->toString(),
            'path' => $path,
            'url' => null,
            'sort_order' => $request->integer('sort_order'),
        ]);

        return back()->with('status', __('dashboard.added_video'));
    }

    public function destroyVideo(Video $video): RedirectResponse
    {
        if ($video->path) {
            Storage::disk('public')->delete($video->path);
        }

        $video->delete();

        return back()->with('status', __('dashboard.deleted_video'));
    }

    public function storeFile(StorePdfFileRequest $request, Chapter $chapter): RedirectResponse
    {
        $type = ChapterFileType::from($request->string('type')->toString());
        $extension = strtolower($request->file('file')->getClientOriginalExtension());

        if (! $this->extensionMatches($type, $extension)) {
            return back()->withErrors(['file' => __('dashboard.extension_mismatch')])->withInput();
        }

        $path = $request->file('file')->store(
            "courses/{$chapter->course_id}/chapters/{$chapter->id}/files",
            'public',
        );

        $chapter->files()->create([
            'title' => $request->string('title')->toString(),
            'type' => $type,
            'path' => $path,
        ]);

        return back()->with('status', __('dashboard.added_file'));
    }

    public function destroyFile(PdfFile $chapterFile): RedirectResponse
    {
        if ($chapterFile->path) {
            Storage::disk('public')->delete($chapterFile->path);
        }

        $chapterFile->delete();

        return back()->with('status', __('dashboard.deleted_file'));
    }

    public function storeQuiz(QuizRequest $request, Chapter $chapter): RedirectResponse
    {
        if ($chapter->quiz()->exists()) {
            return back()->withErrors(['title' => __('dashboard.quiz_exists')]);
        }

        $chapter->quiz()->create($request->validated());

        return back()->with('status', __('dashboard.added_quiz'));
    }

    public function updateQuiz(QuizRequest $request, Quiz $quiz): RedirectResponse
    {
        $quiz->update($request->validated());

        return back()->with('status', __('dashboard.updated_quiz'));
    }

    public function destroyQuiz(Quiz $quiz): RedirectResponse
    {
        $quiz->delete();

        return back()->with('status', __('dashboard.deleted_quiz'));
    }

    public function destroyMessage(Course $course, CourseMessage $courseMessage): RedirectResponse
    {
        if ($courseMessage->course_id !== $course->id) {
            abort(404);
        }

        $courseMessage->delete();

        return back()->with('status', __('dashboard.deleted_message'));
    }

    /**
     * @return array<string, mixed>
     */
    private function courseAttributes(CourseRequest|UpdateCourseRequest $request): array
    {
        $attributes = collect($request->validated())->except(['image'])->all();

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('courses', 'public');
            $attributes['image_url'] = url(Storage::disk('public')->url($path));
        }

        return $attributes;
    }

    private function extensionMatches(ChapterFileType $type, string $extension): bool
    {
        return match ($type) {
            ChapterFileType::Pdf => $extension === 'pdf',
            ChapterFileType::Powerpoint => in_array($extension, ['ppt', 'pptx'], true),
        };
    }
}
