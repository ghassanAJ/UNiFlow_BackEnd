<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Requests\CourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Course::query()->with('teacher')->orderBy('title');

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->teacherProfile?->id ?? 0);
        } elseif ($user->isStudent()) {
            $query->where('status', CourseStatus::Available);
        }

        return response()->json([
            'courses' => $query->get()->map(fn (Course $course) => $course->toApiArray($user))->all(),
        ]);
    }

    public function mine(Request $request): JsonResponse
    {
        $user = $request->user();

        $courses = $user->enrolledCourses()
            ->wherePivotIn('status', [EnrollmentStatus::Studying->value, EnrollmentStatus::Passed->value])
            ->with('teacher')
            ->orderBy('title')
            ->get()
            ->map(fn (Course $course) => $course->toApiArray($user))
            ->all();

        return response()->json([
            'courses' => $courses,
        ]);
    }

    public function store(CourseRequest $request): JsonResponse
    {
        $course = Course::query()->create($this->courseAttributes($request));
        $course->load('teacher.user');

        return response()->json([
            'course' => $course->toApiArray($request->user()),
        ], 201);
    }

    public function show(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();

        if (! CourseAccess::canView($user, $course)) {
            return CourseAccess::forbidden();
        }

        return response()->json([
            'course' => $course->toApiArray($user, CourseAccess::canViewContent($user, $course)),
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course): JsonResponse
    {
        $course->update($this->courseAttributes($request));
        $course->load('teacher.user');

        return response()->json([
            'course' => $course->toApiArray($request->user()),
        ]);
    }

    public function destroy(Course $course): JsonResponse
    {
        $course->delete();

        return response()->json([
            'message' => 'تم حذف المادة.',
        ]);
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
}
