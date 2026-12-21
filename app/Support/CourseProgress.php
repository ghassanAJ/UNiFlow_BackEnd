<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizResult;
use App\Models\User;

class CourseProgress
{
    /**
     * @return array{percent: float|int, passed_quizzes: int, total_quizzes: int}
     */
    public static function for(User $student, Course $course): array
    {
        $quizIds = Quiz::query()
            ->whereHas('chapter', fn ($query) => $query->where('course_id', $course->id))
            ->pluck('id');

        $total = $quizIds->count();
        $passed = $total === 0
            ? 0
            : QuizResult::query()
                ->where('user_id', $student->id)
                ->whereIn('quiz_id', $quizIds)
                ->where('passed', true)
                ->count();

        return [
            'percent' => $total === 0 ? 0 : round(($passed / $total) * 100, 2),
            'passed_quizzes' => $passed,
            'total_quizzes' => $total,
        ];
    }
}
