<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    /** @use HasFactory<\Database\Factories\EnrollmentFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $this->loadMissing('course.specialization');

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'course' => [
                'id' => $this->course->id,
                'title' => $this->course->title,
                'status' => $this->course->status->value,
                'type' => $this->course->type->value,
                'specialization' => [
                    'id' => $this->course->specialization->id,
                    'name' => $this->course->specialization->name,
                ],
            ],
        ];
    }
}
