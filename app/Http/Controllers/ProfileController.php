<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\SemesterProgramCourse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isStudent()) {
            return response()->json($this->studentProfile($user));
        }

        if ($user->isTeacher()) {
            return response()->json($this->teacherProfile($user));
        }

        return response()->json([
            'user' => $user->toAuthArray(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function studentProfile(\App\Models\User $user): array
    {
        $user->loadMissing(['studentProfile.college', 'college']);
        $student = $user->studentProfile;

        $enrollments = Enrollment::query()
            ->where('user_id', $user->id)
            ->with('course.specialization')
            ->orderBy('id')
            ->get()
            ->map(function (Enrollment $enrollment) use ($user) {
                $payload = $enrollment->toApiArray();
                $payload['progress'] = \App\Support\CourseProgress::for($user, $enrollment->course);

                return $payload;
            })
            ->all();

        return [
            'user' => $user->toAuthArray(),
            'student' => $student?->toApiArray(withEnrollments: true),
            'enrollments' => $enrollments,
            'program' => $this->program($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function teacherProfile(\App\Models\User $user): array
    {
        $teacher = $user->teacherProfile()->with(['user', 'courses.specialization'])->withCount('courses')->first();

        return [
            'user' => $user->fresh()->toAuthArray(),
            'teacher' => $teacher?->toApiArray(withCourses: true),
        ];
    }

    /**
     * @return list<array{semester: int, courses: list<array<string, mixed>>}>
     */
    private function program(\App\Models\User $student): array
    {
        $items = $student->semesterProgramCourses()
            ->with('course.specialization')
            ->orderBy('semester')
            ->orderBy('course_id')
            ->get()
            ->groupBy('semester');

        return $items->map(function ($rows, $semester) {
            return [
                'semester' => (int) $semester,
                'courses' => $rows->map(function (SemesterProgramCourse $row) {
                    return [
                        'program_course_id' => $row->id,
                        'semester' => $row->semester,
                        'course' => [
                            'id' => $row->course->id,
                            'title' => $row->course->title,
                            'status' => $row->course->status->value,
                            'specialization' => [
                                'id' => $row->course->specialization->id,
                                'name' => $row->course->specialization->name,
                            ],
                        ],
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    }
}
