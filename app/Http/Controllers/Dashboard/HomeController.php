<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\College;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('dashboard.home', [
            'counts' => [
                'colleges' => College::query()->count(),
                'specializations' => Specialization::query()->count(),
                'teachers' => Teacher::query()->count(),
                'students' => Student::query()->count(),
                'courses' => Course::query()->count(),
                'available_courses' => Course::query()->where('status', CourseStatus::Available)->count(),
                'enrollments' => Enrollment::query()->where('status', EnrollmentStatus::Studying)->count(),
                'announcements' => Announcement::query()->count(),
            ],
            'courses' => Course::query()->with(['teacher', 'specialization'])->latest('id')->limit(5)->get(),
            'announcements' => Announcement::query()->latest('published_at')->limit(4)->get(),
        ]);
    }
}
