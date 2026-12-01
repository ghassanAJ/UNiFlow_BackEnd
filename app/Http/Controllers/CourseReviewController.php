<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseReviewRequest;
use App\Models\Course;
use App\Models\CourseReview;
use App\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseReviewController extends Controller
{
    public function index(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();

        if (! CourseAccess::canView($user, $course) && ! $course->isApprovedFor($user)) {
            return CourseAccess::forbidden();
        }

        $reviews = $course->reviews()->with('student.studentProfile')->get();

        return response()->json([
            'average_rating' => $this->average($course),
            'reviews_count' => $reviews->count(),
            'reviews' => $reviews->map(fn (CourseReview $review) => $review->toApiArray())->values()->all(),
        ]);
    }

    public function store(StoreCourseReviewRequest $request, Course $course): JsonResponse
    {
        $user = $request->user();

        if (! $course->isApprovedFor($user)) {
            return response()->json([
                'message' => 'يمكنك تقييم المواد المسجّل فيها فقط.',
            ], 403);
        }

        if ($course->reviews()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'message' => 'لقد قيّمت هذه المادة مسبقاً.',
            ], 422);
        }

        $review = $course->reviews()->create([
            'user_id' => $user->id,
            'rating' => $request->integer('rating'),
            'message' => $request->string('message')->toString(),
        ]);

        $course->refresh();

        return response()->json([
            'message' => 'تم نشر تقييمك.',
            'average_rating' => $this->average($course),
            'review' => $review->toApiArray(),
        ], 201);
    }

    public function update(StoreCourseReviewRequest $request, Course $course): JsonResponse
    {
        $review = $course->reviews()->where('user_id', $request->user()->id)->first();

        if ($review === null) {
            return response()->json([
                'message' => 'لم تقيّم هذه المادة بعد.',
            ], 404);
        }

        $review->update([
            'rating' => $request->integer('rating'),
            'message' => $request->string('message')->toString(),
        ]);

        $course->refresh();

        return response()->json([
            'message' => 'تم تحديث تقييمك.',
            'average_rating' => $this->average($course),
            'review' => $review->toApiArray(),
        ]);
    }

    private function average(Course $course): ?float
    {
        return $course->average_rating === null ? null : round((float) $course->average_rating, 2);
    }
}
