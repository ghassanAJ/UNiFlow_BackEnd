<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StudentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function index(): JsonResponse
    {
        $students = Student::query()
            ->with(['user', 'college'])
            ->withCount('enrollments')
            ->get()
            ->sortBy(fn (Student $student) => $student->user->university_id)
            ->values()
            ->map(fn (Student $student) => $student->toApiArray())
            ->all();

        return response()->json([
            'students' => $students,
        ]);
    }

    public function show(Student $student): JsonResponse
    {
        $student->load(['user', 'college', 'enrollments.course.specialization']);
        $student->loadCount('enrollments');

        return response()->json([
            'student' => $student->toApiArray(withEnrollments: true),
        ]);
    }

    public function store(StudentRequest $request): JsonResponse
    {
        $student = DB::transaction(function () use ($request) {
            $user = User::query()->create([
                'name' => $request->string('name')->toString(),
                'university_id' => $request->string('university_id')->toString(),
                'email' => $request->string('email')->toString(),
                'password' => $request->string('password')->toString(),
                'role' => Role::Student,
                'college_id' => $request->integer('college_id'),
                'email_verified_at' => now(),
            ]);

            return Student::query()->create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'college_id' => $user->college_id,
            ]);
        });

        $student->load(['user', 'college']);
        $student->enrollments_count = 0;

        return response()->json([
            'student' => $student->toApiArray(),
        ], 201);
    }

    public function update(StudentRequest $request, Student $student): JsonResponse
    {
        DB::transaction(function () use ($request, $student) {
            $user = $student->user;
            $user->fill([
                'name' => $request->string('name')->toString(),
                'university_id' => $request->string('university_id')->toString(),
                'email' => $request->string('email')->toString(),
            ]);

            if ($request->filled('password')) {
                $user->password = $request->string('password')->toString();
                $user->tokens()->delete();
            }

            $user->save();

            $student->update([
                'name' => $user->name,
                'email' => $user->email,
            ]);
        });

        $student->load(['user', 'college']);
        $student->loadCount('enrollments');

        return response()->json([
            'student' => $student->toApiArray(),
        ]);
    }

    public function destroy(Student $student): JsonResponse
    {
        $user = $student->user;

        if ($user->enrollments()->exists() || $user->semesterProgramCourses()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف طالب لديه تسجيلات أو برنامج فصلي.',
            ], 422);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'تم حذف الطالب.',
        ]);
    }

    public function updateEnrollment(UpdateEnrollmentRequest $request, Student $student, Enrollment $enrollment): JsonResponse
    {
        if ($enrollment->user_id !== $student->user_id) {
            abort(404);
        }

        $enrollment->update([
            'status' => $request->string('status')->toString(),
        ]);

        return response()->json([
            'enrollment' => $enrollment->toApiArray(),
        ]);
    }

    public function myEnrollments(Request $request): JsonResponse
    {
        $enrollments = Enrollment::query()
            ->where('user_id', $request->user()->id)
            ->with('course.specialization')
            ->orderBy('id')
            ->get()
            ->map(function (Enrollment $enrollment) use ($request) {
                $payload = $enrollment->toApiArray();
                $payload['progress'] = \App\Support\CourseProgress::for($request->user(), $enrollment->course);

                return $payload;
            })
            ->all();

        return response()->json([
            'enrollments' => $enrollments,
        ]);
    }
}
