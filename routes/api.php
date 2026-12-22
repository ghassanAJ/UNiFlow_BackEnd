<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\CollegeController;
use App\Http\Controllers\CollegeTeacherController;
use App\Http\Controllers\CourseProgressController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseMessageController;
use App\Http\Controllers\CourseMaterialController;
use App\Http\Controllers\CourseReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\RoleAreaController;
use App\Http\Controllers\SemesterProgramController;
use App\Http\Controllers\SpecializationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store']);
Route::get('/videos/{video}/stream', [CourseMaterialController::class, 'streamVideo'])->name('videos.stream');
Route::get('/teachers/{teacher}/photo', [TeacherController::class, 'photo'])->name('teachers.photo');
Route::get('/chapter-files/{chapterFile}/download', [CourseMaterialController::class, 'downloadFile'])->name('chapter-files.download');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/my-profile', [ProfileController::class, 'show']);
    Route::put('/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'destroy']);

    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show']);

    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::get('/teachers/{teacher}', [TeacherController::class, 'show']);

    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::get('/courses/{course}/reviews', [CourseReviewController::class, 'index']);
    Route::get('/courses/{course}/progress', [CourseProgressController::class, 'show']);
    Route::put('/courses/{course}', [CourseController::class, 'update']);

    Route::get('/courses/{course}/messages', [CourseMessageController::class, 'index']);
    Route::post('/courses/{course}/messages', [CourseMessageController::class, 'store']);
    Route::delete('/courses/{course}/messages/{courseMessage}', [CourseMessageController::class, 'destroy']);

    Route::get('/courses/{course}/chapters', [ChapterController::class, 'index']);
    Route::post('/courses/{course}/chapters', [ChapterController::class, 'store']);
    Route::get('/chapters/{chapter}', [ChapterController::class, 'show']);
    Route::put('/chapters/{chapter}', [ChapterController::class, 'update']);
    Route::delete('/chapters/{chapter}', [ChapterController::class, 'destroy']);
    Route::get('/chapters/{chapter}/videos', [CourseMaterialController::class, 'indexVideos']);
    Route::post('/chapters/{chapter}/videos', [CourseMaterialController::class, 'storeVideo']);
    Route::get('/videos/{video}', [CourseMaterialController::class, 'showVideo']);
    Route::put('/videos/{video}', [CourseMaterialController::class, 'updateVideo']);
    Route::delete('/videos/{video}', [CourseMaterialController::class, 'destroyVideo']);
    Route::get('/chapters/{chapter}/files', [CourseMaterialController::class, 'indexFiles']);
    Route::post('/chapters/{chapter}/files', [CourseMaterialController::class, 'storeFile']);
    Route::put('/chapter-files/{chapterFile}', [CourseMaterialController::class, 'updateFile']);
    Route::delete('/chapter-files/{chapterFile}', [CourseMaterialController::class, 'destroyFile']);
    Route::get('/chapters/{chapter}/quiz', [QuizController::class, 'show']);
    Route::post('/chapters/{chapter}/quiz', [QuizController::class, 'store']);
    Route::put('/quizzes/{quiz}', [QuizController::class, 'update']);
    Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy']);

    Route::middleware('role:student')->group(function () {
        Route::get('/my-courses', [CourseController::class, 'mine']);
        Route::get('/my-enrollments', [StudentController::class, 'myEnrollments']);
        Route::get('/my-program', [SemesterProgramController::class, 'mine']);
        Route::post('/courses/{course}/reviews', [CourseReviewController::class, 'store']);
        Route::put('/courses/{course}/reviews', [CourseReviewController::class, 'update']);
        Route::post('/quizzes/{quiz}/result', [CourseProgressController::class, 'storeResult']);
    });

    Route::middleware('role:student,teacher')->group(function () {
        Route::get('/college/teachers', [CollegeTeacherController::class, 'index']);
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', RoleAreaController::class);
        Route::get('/students', [StudentController::class, 'index']);
        Route::post('/students', [StudentController::class, 'store']);
        Route::get('/students/{student}', [StudentController::class, 'show']);
        Route::put('/students/{student}', [StudentController::class, 'update']);
        Route::delete('/students/{student}', [StudentController::class, 'destroy']);
        Route::put('/students/{student}/enrollments/{enrollment}', [StudentController::class, 'updateEnrollment']);
        Route::post('/teachers', [TeacherController::class, 'store']);
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);
        Route::post('/courses', [CourseController::class, 'store']);
        Route::delete('/courses/{course}', [CourseController::class, 'destroy']);

        Route::get('/colleges', [CollegeController::class, 'index']);
        Route::post('/colleges', [CollegeController::class, 'store']);
        Route::put('/colleges/{college}', [CollegeController::class, 'update']);
        Route::delete('/colleges/{college}', [CollegeController::class, 'destroy']);

        Route::get('/specializations', [SpecializationController::class, 'index']);
        Route::post('/specializations', [SpecializationController::class, 'store']);
        Route::put('/specializations/{specialization}', [SpecializationController::class, 'update']);
        Route::delete('/specializations/{specialization}', [SpecializationController::class, 'destroy']);

        Route::get('/students/{student}/program', [SemesterProgramController::class, 'index']);
        Route::post('/students/{student}/program', [SemesterProgramController::class, 'store']);
        Route::delete('/students/{student}/program/{semesterProgramCourse}', [SemesterProgramController::class, 'destroy']);

        Route::post('/announcements', [AnnouncementController::class, 'store']);
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update']);
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy']);
    });
    Route::get('/teacher', RoleAreaController::class)->middleware('role:teacher');
    Route::get('/student', RoleAreaController::class)->middleware('role:student');
});
