<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Models\College;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SemesterProgramCourse;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentPageController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());

        $students = Student::query()
            ->with(['user', 'college'])
            ->withCount('enrollments')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('user', fn ($user) => $user->where('university_id', 'like', $like));
                });
            })
            ->orderBy('name')
            ->get();

        return view('dashboard.students', [
            'students' => $students,
            'q' => $term,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.student-form', [
            'student' => null,
            'colleges' => College::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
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

        return redirect()->route('dashboard.students.show', $student)->with('status', __('dashboard.added_student'));
    }

    public function show(Student $student): View
    {
        $student->load(['user', 'college', 'enrollments.course.specialization']);
        $program = $student->user->semesterProgramCourses()->with('course')->orderBy('semester')->get();
        $courses = Course::query()
            ->whereHas('specialization', fn ($query) => $query->where('college_id', $student->college_id))
            ->orderBy('title')
            ->get();

        return view('dashboard.student-show', [
            'student' => $student,
            'program' => $program,
            'courses' => $courses,
        ]);
    }

    public function edit(Student $student): View
    {
        $student->load(['user', 'college']);

        return view('dashboard.student-form', [
            'student' => $student,
            'colleges' => College::query()->orderBy('name')->get(),
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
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

        return redirect()->route('dashboard.students.show', $student)->with('status', __('dashboard.updated_student'));
    }

    public function destroy(Student $student): RedirectResponse
    {
        $user = $student->user;

        if ($user->enrollments()->exists() || $user->semesterProgramCourses()->exists()) {
            return back()->withErrors([
                'delete' => __('dashboard.student_blocked'),
            ]);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return redirect()->route('dashboard.students.index')->with('status', __('dashboard.deleted_student'));
    }

    public function updateEnrollment(UpdateEnrollmentRequest $request, Student $student, Enrollment $enrollment): RedirectResponse
    {
        if ($enrollment->user_id !== $student->user_id) {
            abort(404);
        }

        $enrollment->update([
            'status' => $request->string('status')->toString(),
        ]);

        return back()->with('status', __('dashboard.updated_enrollment'));
    }

    public function storeProgram(Request $request, Student $student): RedirectResponse
    {
        $user = $student->user;

        if ($user->college_id === null) {
            return back()->withErrors(['course_id' => __('dashboard.need_college')]);
        }

        $data = $request->validate([
            'semester' => ['required', 'integer', 'min:1', 'max:12'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
        ], [
            'semester.required' => 'رقم الفصل مطلوب.',
            'course_id.required' => 'المادة مطلوبة.',
            'course_id.exists' => 'المادة غير موجودة.',
        ]);

        $course = Course::query()->with('specialization')->findOrFail($data['course_id']);

        if ($course->specialization->college_id !== $user->college_id) {
            return back()->withErrors(['course_id' => __('dashboard.course_outside_college')])->withInput();
        }

        if (SemesterProgramCourse::query()->where('student_id', $user->id)->where('course_id', $course->id)->exists()) {
            return back()->withErrors(['course_id' => __('dashboard.course_already_in_program')])->withInput();
        }

        $existing = Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->first();

        if ($existing !== null && $existing->status !== EnrollmentStatus::Withdrawn) {
            return back()->withErrors(['course_id' => __('dashboard.already_enrolled')])->withInput();
        }

        DB::transaction(function () use ($data, $user, $course, $existing) {
            SemesterProgramCourse::query()->create([
                'student_id' => $user->id,
                'course_id' => $course->id,
                'semester' => $data['semester'],
            ]);

            if ($existing !== null) {
                $existing->update(['status' => EnrollmentStatus::Studying]);
            } else {
                Enrollment::query()->create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'status' => EnrollmentStatus::Studying,
                ]);
            }
        });

        return back()->with('status', __('dashboard.added_program'));
    }

    public function destroyProgram(Student $student, SemesterProgramCourse $program): RedirectResponse
    {
        if ($program->student_id !== $student->user_id) {
            abort(404);
        }

        DB::transaction(function () use ($student, $program) {
            Enrollment::query()
                ->where('user_id', $student->user_id)
                ->where('course_id', $program->course_id)
                ->delete();
            $program->delete();
        });

        return back()->with('status', __('dashboard.removed_program'));
    }
}
