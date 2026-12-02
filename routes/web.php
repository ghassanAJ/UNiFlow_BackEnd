<?php

use App\Http\Controllers\Dashboard\AnnouncementPageController;
use App\Http\Controllers\Dashboard\AuthController;
use App\Http\Controllers\Dashboard\CollegePageController;
use App\Http\Controllers\Dashboard\CoursePageController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Dashboard\LocaleController;
use App\Http\Controllers\Dashboard\SpecializationPageController;
use App\Http\Controllers\Dashboard\StudentPageController;
use App\Http\Controllers\Dashboard\TeacherPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'UniFlow',
    ]);
});

Route::prefix('dashboard')->middleware('dashboard.locale')->name('dashboard.')->group(function () {
    Route::post('/locale', [LocaleController::class, 'update'])->name('locale');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'dashboard.admin'])->group(function () {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [HomeController::class, 'index'])->name('home');

        Route::get('/colleges', [CollegePageController::class, 'index'])->name('colleges.index');
        Route::post('/colleges', [CollegePageController::class, 'store'])->name('colleges.store');
        Route::put('/colleges/{college}', [CollegePageController::class, 'update'])->name('colleges.update');
        Route::delete('/colleges/{college}', [CollegePageController::class, 'destroy'])->name('colleges.destroy');

        Route::get('/specializations', [SpecializationPageController::class, 'index'])->name('specializations.index');
        Route::post('/specializations', [SpecializationPageController::class, 'store'])->name('specializations.store');
        Route::put('/specializations/{specialization}', [SpecializationPageController::class, 'update'])->name('specializations.update');
        Route::delete('/specializations/{specialization}', [SpecializationPageController::class, 'destroy'])->name('specializations.destroy');

        Route::get('/teachers', [TeacherPageController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/create', [TeacherPageController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [TeacherPageController::class, 'store'])->name('teachers.store');
        Route::get('/teachers/{teacher}/edit', [TeacherPageController::class, 'edit'])->name('teachers.edit');
        Route::put('/teachers/{teacher}', [TeacherPageController::class, 'update'])->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherPageController::class, 'destroy'])->name('teachers.destroy');

        Route::get('/students', [StudentPageController::class, 'index'])->name('students.index');
        Route::get('/students/create', [StudentPageController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentPageController::class, 'store'])->name('students.store');
        Route::get('/students/{student}', [StudentPageController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/edit', [StudentPageController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentPageController::class, 'update'])->name('students.update');
        Route::delete('/students/{student}', [StudentPageController::class, 'destroy'])->name('students.destroy');
        Route::put('/students/{student}/enrollments/{enrollment}', [StudentPageController::class, 'updateEnrollment'])->name('students.enrollments.update');
        Route::post('/students/{student}/program', [StudentPageController::class, 'storeProgram'])->name('students.program.store');
        Route::delete('/students/{student}/program/{program}', [StudentPageController::class, 'destroyProgram'])->name('students.program.destroy');

        Route::get('/courses', [CoursePageController::class, 'index'])->name('courses.index');
        Route::get('/courses/create', [CoursePageController::class, 'create'])->name('courses.create');
        Route::post('/courses', [CoursePageController::class, 'store'])->name('courses.store');
        Route::get('/courses/{course}', [CoursePageController::class, 'show'])->name('courses.show');
        Route::get('/courses/{course}/edit', [CoursePageController::class, 'edit'])->name('courses.edit');
        Route::put('/courses/{course}', [CoursePageController::class, 'update'])->name('courses.update');
        Route::delete('/courses/{course}', [CoursePageController::class, 'destroy'])->name('courses.destroy');
        Route::post('/courses/{course}/chapters', [CoursePageController::class, 'storeChapter'])->name('chapters.store');
        Route::put('/chapters/{chapter}', [CoursePageController::class, 'updateChapter'])->name('chapters.update');
        Route::delete('/chapters/{chapter}', [CoursePageController::class, 'destroyChapter'])->name('chapters.destroy');
        Route::post('/chapters/{chapter}/videos', [CoursePageController::class, 'storeVideo'])->name('videos.store');
        Route::delete('/videos/{video}', [CoursePageController::class, 'destroyVideo'])->name('videos.destroy');
        Route::post('/chapters/{chapter}/files', [CoursePageController::class, 'storeFile'])->name('files.store');
        Route::delete('/chapter-files/{chapterFile}', [CoursePageController::class, 'destroyFile'])->name('files.destroy');
        Route::post('/chapters/{chapter}/quiz', [CoursePageController::class, 'storeQuiz'])->name('quizzes.store');
        Route::put('/quizzes/{quiz}', [CoursePageController::class, 'updateQuiz'])->name('quizzes.update');
        Route::delete('/quizzes/{quiz}', [CoursePageController::class, 'destroyQuiz'])->name('quizzes.destroy');
        Route::delete('/courses/{course}/messages/{courseMessage}', [CoursePageController::class, 'destroyMessage'])->name('messages.destroy');

        Route::get('/announcements', [AnnouncementPageController::class, 'index'])->name('announcements.index');
        Route::get('/announcements/create', [AnnouncementPageController::class, 'create'])->name('announcements.create');
        Route::post('/announcements', [AnnouncementPageController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}/edit', [AnnouncementPageController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [AnnouncementPageController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementPageController::class, 'destroy'])->name('announcements.destroy');
    });
});
