<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChapterRequest;
use App\Models\Chapter;
use App\Models\Course;
use App\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChapterController extends Controller
{
    public function index(Request $request, Course $course): JsonResponse
    {
        if (! $this->canRead($request, $course)) {
            return CourseAccess::forbidden();
        }

        $chapters = $course->chapters()->with(['videos', 'files', 'quiz'])->get();

        return response()->json([
            'chapters' => $chapters->map(fn (Chapter $chapter) => $chapter->toApiArray())->all(),
        ]);
    }

    public function store(ChapterRequest $request, Course $course): JsonResponse
    {
        $chapter = $course->chapters()->create($request->validated());

        return response()->json([
            'chapter' => $chapter->toApiArray(),
        ], 201);
    }

    public function show(Request $request, Chapter $chapter): JsonResponse
    {
        if (! $this->canRead($request, $chapter->course)) {
            return CourseAccess::forbidden();
        }

        return response()->json([
            'chapter' => $chapter->toApiArray(),
        ]);
    }

    public function update(ChapterRequest $request, Chapter $chapter): JsonResponse
    {
        $chapter->update($request->validated());

        return response()->json([
            'chapter' => $chapter->fresh(['videos', 'files', 'quiz'])->toApiArray(),
        ]);
    }

    public function destroy(Request $request, Chapter $chapter): JsonResponse
    {
        if (! CourseAccess::canManage($request->user(), $chapter->course)) {
            return CourseAccess::forbidden();
        }

        $chapter->delete();

        return response()->json([
            'message' => 'تم حذف المحاضرة.',
        ]);
    }

    private function canRead(Request $request, Course $course): bool
    {
        $user = $request->user();

        return CourseAccess::canManage($user, $course) || CourseAccess::canViewContent($user, $course);
    }
}
