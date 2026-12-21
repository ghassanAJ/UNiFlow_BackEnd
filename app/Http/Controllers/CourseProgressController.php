<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizResult;
use App\Support\CourseAccess;
use App\Support\CourseProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseProgressController extends Controller
{
    public function show(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();

        if ($user->isStudent()) {
            if (! CourseAccess::isEnrolled($user, $course)) {
                return CourseAccess::forbidden();
            }

            return response()->json([
                'course_id' => $course->id,
                'progress' => CourseProgress::for($user, $course),
            ]);
        }

        if (! CourseAccess::canManage($user, $course)) {
            return CourseAccess::forbidden();
        }

        $students = $course->enrollments()
            ->whereIn('status', [EnrollmentStatus::Studying, EnrollmentStatus::Passed])
            ->with('student.studentProfile')
            ->get()
            ->map(function ($enrollment) use ($course) {
                $student = $enrollment->student;

                return [
                    'user_id' => $student->id,
                    'student_id' => $student->studentProfile?->id,
                    'name' => $student->studentProfile->name ?? $student->name,
                    'university_id' => $student->university_id,
                    'status' => $enrollment->status->value,
                    'progress' => CourseProgress::for($student, $course),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'course_id' => $course->id,
            'students' => $students,
        ]);
    }

    public function storeResult(Request $request, Quiz $quiz): JsonResponse
    {
        $user = $request->user();
        $quiz->loadMissing('chapter.course');
        $course = $quiz->chapter->course;

        if (! $user->isStudent() || ! CourseAccess::isEnrolled($user, $course)) {
            return CourseAccess::forbidden();
        }

        $data = $request->validate([
            'result' => ['required', 'in:passed,failed'],
        ], [
            'result.required' => 'نتيجة الكويز مطلوبة.',
            'result.in' => 'نتيجة الكويز يجب أن تكون passed أو failed.',
        ]);

        $passed = $data['result'] === 'passed';
        $existing = QuizResult::query()
            ->where('quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null && $existing->passed) {
            $passed = true;
        }

        QuizResult::query()->updateOrCreate(
            [
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
            ],
            [
                'passed' => $passed,
                'submitted_at' => now(),
            ],
        );

        return response()->json([
            'quiz_id' => $quiz->id,
            'result' => $passed ? 'passed' : 'failed',
            'progress' => CourseProgress::for($user, $course),
        ]);
    }
}
