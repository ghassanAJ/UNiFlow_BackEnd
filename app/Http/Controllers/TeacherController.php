<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\TeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherController extends Controller
{
    public function index(): JsonResponse
    {
        $teachers = Teacher::query()
            ->with(['user', 'courses.specialization'])
            ->withCount('courses')
            ->get()
            ->sortBy(fn (Teacher $teacher) => $teacher->user->university_id)
            ->values()
            ->map(fn (Teacher $teacher) => $teacher->toApiArray(withCourses: true))
            ->all();

        return response()->json([
            'teachers' => $teachers,
        ]);
    }

    public function photo(Teacher $teacher): StreamedResponse|RedirectResponse|JsonResponse
    {
        $photo = $teacher->photo;

        if ($photo === null || $photo === '') {
            return response()->json([
                'message' => 'لا توجد صورة لهذا المدرّس.',
            ], 404);
        }

        if (preg_match('#^https?://#i', $photo) === 1 && ! str_contains($photo, '/storage/teachers/')) {
            return redirect()->away($photo);
        }

        $path = $photo;
        if (preg_match('#/storage/(.+)$#', $photo, $matches) === 1) {
            $path = $matches[1];
        }

        if (! Storage::disk('public')->exists($path)) {
            return response()->json([
                'message' => 'صورة المدرّس غير موجودة.',
            ], 404);
        }

        return Storage::disk('public')->response($path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function show(Teacher $teacher): JsonResponse
    {
        $teacher->load(['user', 'courses.specialization']);
        $teacher->loadCount('courses');

        return response()->json([
            'teacher' => $teacher->toApiArray(withCourses: true),
        ]);
    }

    public function store(TeacherRequest $request): JsonResponse
    {
        $teacher = DB::transaction(function () use ($request) {
            $user = User::query()->create([
                'name' => $request->string('name')->toString(),
                'university_id' => $request->string('university_id')->toString(),
                'email' => $request->string('email')->toString(),
                'password' => $request->string('password')->toString(),
                'role' => Role::Teacher,
                'email_verified_at' => now(),
            ]);

            return Teacher::query()->create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $request->input('phone'),
                'photo' => $this->photoValue($request),
            ]);
        });

        $teacher->load('user');
        $teacher->courses_count = 0;

        return response()->json([
            'teacher' => $teacher->toApiArray(),
        ], 201);
    }

    public function update(TeacherRequest $request, Teacher $teacher): JsonResponse
    {
        DB::transaction(function () use ($request, $teacher) {
            $user = $teacher->user;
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

            $attributes = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $request->input('phone'),
            ];

            $photo = $this->photoValue($request);
            if ($photo !== null) {
                $attributes['photo'] = $photo;
            }

            $teacher->update($attributes);
        });

        $teacher->load('user');
        $teacher->loadCount('courses');

        return response()->json([
            'teacher' => $teacher->toApiArray(),
        ]);
    }

    public function destroy(Teacher $teacher): JsonResponse
    {
        if ($teacher->courses()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف مدرّس مرتبط بمواد.',
            ], 422);
        }

        DB::transaction(function () use ($teacher) {
            $user = $teacher->user;
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'تم حذف المدرّس.',
        ]);
    }

    private function photoValue(TeacherRequest $request): ?string
    {
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('teachers', 'public');

            return url(Storage::disk('public')->url($path));
        }

        $url = $request->input('photo_url');

        return is_string($url) && $url !== '' ? $url : null;
    }
}
