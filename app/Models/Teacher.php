<?php

namespace App\Models;

use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    /** @use HasFactory<\Database\Factories\TeacherFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'photo',
        'email',
        'phone',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(bool $withCourses = false): array
    {
        $this->loadMissing('user');

        $payload = [
            'id' => $this->id,
            'name' => $this->name,
            'photo' => $this->photoUrl(),
            'email' => $this->email,
            'phone' => $this->phone,
            'university_id' => $this->user->university_id,
            'role' => $this->user->role->value,
            'courses_count' => (int) ($this->courses_count ?? $this->courses()->count()),
        ];

        if ($withCourses) {
            $this->loadMissing('courses.specialization');
            $payload['courses'] = $this->courses
                ->map(fn (Course $course) => [
                    'id' => $course->id,
                    'title' => $course->title,
                    'status' => $course->status->value,
                    'type' => $course->type->value,
                    'specialization' => [
                        'id' => $course->specialization->id,
                        'name' => $course->specialization->name,
                    ],
                ])
                ->values()
                ->all();
        }

        return $payload;
    }

    public function photoUrl(): ?string
    {
        if ($this->photo === null || $this->photo === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $this->photo) === 1 && ! str_contains($this->photo, '/storage/teachers/')) {
            return $this->photo;
        }

        return route('teachers.photo', $this);
    }
}
