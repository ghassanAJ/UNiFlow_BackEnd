<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Http\Requests\StoreSemesterProgramCourseRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SemesterProgramCourse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SemesterProgramController extends Controller
{
    public function index(User $student): JsonResponse
    {
        if (! $student->isStudent()) {
            abort(404);
        }

        return response()->json([
            'student_id' => $student->id,
            'program' => $this->groupedProgram($student),
        ]);
    }

    public function mine(Request $request): JsonResponse
    {
        return response()->json([
            'program' => $this->groupedProgram($request->user()),
        ]);
    }

    public function store(StoreSemesterProgramCourseRequest $request, User $student): JsonResponse
    {
        if (! $student->isStudent()) {
            abort(404);
        }

        if ($student->college_id === null) {
            return response()->json([
                'message' => 'يجب تحديد كلية الطالب أولاً.',
            ], 422);
        }

        $course = Course::query()->with('specialization')->findOrFail($request->integer('course_id'));

        if ($course->specialization->college_id !== $student->college_id) {
            return response()->json([
                'message' => 'المادة لا تتبع اختصاصاً ضمن كلية الطالب.',
            ], 422);
        }

        $existing = Enrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing !== null && $existing->status !== EnrollmentStatus::Withdrawn) {
            return response()->json([
                'message' => 'الطالب مسجّل في هذه المادة.',
            ], 422);
        }

        $item = DB::transaction(function () use ($request, $student, $course, $existing) {
            $item = SemesterProgramCourse::query()->create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'semester' => $request->integer('semester'),
            ]);

            if ($existing !== null) {
                $existing->update(['status' => EnrollmentStatus::Studying]);
            } else {
                Enrollment::query()->create([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                    'status' => EnrollmentStatus::Studying,
                ]);
            }

            return $item;
        });
        $item->setRelation('course', $course);

        return response()->json([
            'program_course' => $this->programCourseArray($item),
            'message' => 'تمت إضافة المادة إلى البرنامج وتسجيل الطالب فيها.',
        ], 201);
    }

    public function destroy(User $student, SemesterProgramCourse $semesterProgramCourse): JsonResponse
    {
        if (! $student->isStudent() || $semesterProgramCourse->student_id !== $student->id) {
            abort(404);
        }

        DB::transaction(function () use ($student, $semesterProgramCourse) {
            Enrollment::query()
                ->where('user_id', $student->id)
                ->where('course_id', $semesterProgramCourse->course_id)
                ->delete();

            $semesterProgramCourse->delete();
        });

        return response()->json([
            'message' => 'تم حذف المادة وتسجيلها.',
        ]);
    }

    /**
     * @return list<array{semester: int, courses: list<array<string, mixed>>}>
     */
    private function groupedProgram(User $student): array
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
                'courses' => $rows->map(fn (SemesterProgramCourse $row) => $this->programCourseArray($row))->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function programCourseArray(SemesterProgramCourse $row): array
    {
        $row->loadMissing('course.specialization');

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
    }
}
