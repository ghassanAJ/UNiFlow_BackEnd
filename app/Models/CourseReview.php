<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseReview extends Model
{
    /** @use HasFactory<\Database\Factories\CourseReviewFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'rating',
        'message',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    protected static function booted(): void
    {
        static::saved(fn (CourseReview $review) => $review->refreshCourseAverage());
        static::deleted(fn (CourseReview $review) => $review->refreshCourseAverage());
    }

    public function refreshCourseAverage(): void
    {
        $course = Course::query()->find($this->course_id);

        if ($course === null) {
            return;
        }

        $average = static::query()->where('course_id', $course->id)->avg('rating');

        $course->update([
            'average_rating' => $average === null ? null : round((float) $average, 2),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $this->loadMissing('student.studentProfile');

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'message' => $this->message,
            'published_at' => $this->created_at?->toIso8601String(),
            'student' => [
                'name' => $this->student->studentProfile->name ?? $this->student->name,
            ],
        ];
    }
}
