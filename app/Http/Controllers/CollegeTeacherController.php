<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollegeTeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $collegeIds = $this->collegeIds($user);

        if ($collegeIds === []) {
            return response()->json([
                'colleges' => [],
                'teachers' => [],
            ]);
        }

        $teachers = Teacher::query()
            ->with(['user', 'courses' => function ($query) use ($collegeIds) {
                $query->whereHas('specialization', fn ($specialization) => $specialization->whereIn('college_id', $collegeIds))
                    ->with('specialization');
            }])
            ->whereHas('courses.specialization', fn ($query) => $query->whereIn('college_id', $collegeIds))
            ->get()
            ->sortBy(fn (Teacher $teacher) => $teacher->user->university_id)
            ->values()
            ->map(function (Teacher $teacher) {
                $payload = $teacher->toApiArray();
                $payload['courses'] = $teacher->courses
                    ->map(fn (Course $course) => [
                        'id' => $course->id,
                        'title' => $course->title,
                        'status' => $course->status->value,
                        'type' => $course->type->value,
                        'specialization' => [
                            'id' => $course->specialization->id,
                            'name' => $course->specialization->name,
                        ],
                    ])
                    ->values()
                    ->all();
                $payload['courses_count'] = count($payload['courses']);

                return $payload;
            })
            ->all();

        return response()->json([
            'college_ids' => $collegeIds,
            'teachers' => $teachers,
        ]);
    }

    /**
     * @return list<int>
     */
    private function collegeIds(User $user): array
    {
        if ($user->isStudent()) {
            return $user->college_id === null ? [] : [(int) $user->college_id];
        }

        if (! $user->isTeacher()) {
            return [];
        }

        $teacherId = $user->teacherProfile?->id;

        if ($teacherId === null) {
            return [];
        }

        return Course::query()
            ->where('teacher_id', $teacherId)
            ->with('specialization')
            ->get()
            ->pluck('specialization.college_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
