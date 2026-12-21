<?php

namespace App\Support;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class CourseAccess
{
    public static function canView(User $user, Course $course): bool
    {
        if (self::canManage($user, $course)) {
            return true;
        }

        if (! $user->isStudent()) {
            return false;
        }

        return $course->status === CourseStatus::Available || self::isEnrolled($user, $course);
    }

    public static function canManage(User $user, Course $course): bool
    {
        $course->loadMissing('teacher');

        return $user->isAdmin() || ($user->isTeacher() && $course->teacher?->user_id === $user->id);
    }

    public static function canViewContent(User $user, Course $course): bool
    {
        if (self::canManage($user, $course)) {
            return true;
        }

        return $user->isStudent() && self::isEnrolled($user, $course);
    }

    public static function canWatchVideo(User $user, Course $course): bool
    {
        return self::canManage($user, $course) || ($user->isStudent() && self::isEnrolled($user, $course));
    }

    public static function canChat(User $user, Course $course): bool
    {
        if (self::canManage($user, $course)) {
            return true;
        }

        return $user->isStudent() && $course->isApprovedFor($user);
    }

    public static function isEnrolled(User $user, Course $course): bool
    {
        return $course->enrollments()
            ->where('user_id', $user->id)
            ->whereIn('status', [EnrollmentStatus::Studying, EnrollmentStatus::Passed])
            ->exists();
    }

    public static function forbidden(): JsonResponse
    {
        return response()->json([
            'message' => 'ليس لديك صلاحية للوصول إلى هذا الطلب.',
        ], 403);
    }
}
