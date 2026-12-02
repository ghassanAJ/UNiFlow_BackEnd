<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\TeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TeacherPageController extends Controller
{
    public function index(): View
    {
        return view('dashboard.teachers', [
            'teachers' => Teacher::query()->with('user')->withCount('courses')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.teacher-form', ['teacher' => null]);
    }

    public function store(TeacherRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::query()->create([
                'name' => $request->string('name')->toString(),
                'university_id' => $request->string('university_id')->toString(),
                'email' => $request->string('email')->toString(),
                'password' => $request->string('password')->toString(),
                'role' => Role::Teacher,
                'email_verified_at' => now(),
            ]);

            Teacher::query()->create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $request->input('phone'),
                'photo' => $this->photoValue($request),
            ]);
        });

        return redirect()->route('dashboard.teachers.index')->with('status', __('dashboard.added_teacher'));
    }

    public function edit(Teacher $teacher): View
    {
        $teacher->load('user');

        return view('dashboard.teacher-form', ['teacher' => $teacher]);
    }

    public function update(TeacherRequest $request, Teacher $teacher): RedirectResponse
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

        return redirect()->route('dashboard.teachers.index')->with('status', __('dashboard.updated_teacher'));
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        if ($teacher->courses()->exists()) {
            return back()->withErrors([
                'delete' => __('dashboard.teacher_blocked'),
            ]);
        }

        DB::transaction(function () use ($teacher) {
            $user = $teacher->user;
            $user->tokens()->delete();
            $user->delete();
        });

        return redirect()->route('dashboard.teachers.index')->with('status', __('dashboard.deleted_teacher'));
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
