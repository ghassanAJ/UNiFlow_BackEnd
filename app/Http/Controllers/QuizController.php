<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuizRequest;
use App\Models\Chapter;
use App\Models\Quiz;
use App\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function show(Request $request, Chapter $chapter): JsonResponse
    {
        $user = $request->user();

        if (! CourseAccess::canManage($user, $chapter->course) && ! CourseAccess::canViewContent($user, $chapter->course)) {
            return CourseAccess::forbidden();
        }

        if ($chapter->quiz === null) {
            return response()->json([
                'message' => 'لا يوجد كويز لهذه المحاضرة.',
            ], 404);
        }

        return response()->json([
            'quiz' => $chapter->quiz->toApiArray(),
        ]);
    }

    public function store(QuizRequest $request, Chapter $chapter): JsonResponse
    {
        if ($chapter->quiz()->exists()) {
            return response()->json([
                'message' => 'هذه المحاضرة لديها كويز بالفعل.',
            ], 422);
        }

        $quiz = $chapter->quiz()->create($request->validated());

        return response()->json([
            'quiz' => $quiz->toApiArray(),
        ], 201);
    }

    public function update(QuizRequest $request, Quiz $quiz): JsonResponse
    {
        $quiz->update($request->validated());

        return response()->json([
            'quiz' => $quiz->toApiArray(),
        ]);
    }

    public function destroy(Request $request, Quiz $quiz): JsonResponse
    {
        if (! CourseAccess::canManage($request->user(), $quiz->chapter->course)) {
            return CourseAccess::forbidden();
        }

        $quiz->delete();

        return response()->json([
            'message' => 'تم حذف الكويز.',
        ]);
    }
}
