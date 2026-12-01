<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    /** @use HasFactory<\Database\Factories\StudentFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'college_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'user_id', 'user_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(bool $withEnrollments = false): array
    {
        $this->loadMissing(['user', 'college']);

        $payload = [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'university_id' => $this->user->university_id,
            'role' => $this->user->role->value,
            'college' => $this->college === null ? null : [
                'id' => $this->college->id,
                'name' => $this->college->name,
            ],
            'enrollments_count' => (int) ($this->enrollments_count ?? $this->enrollments()->count()),
        ];

        if ($withEnrollments) {
            $this->loadMissing('enrollments.course.specialization');
            $payload['enrollments'] = $this->enrollments
                ->map(fn (Enrollment $enrollment) => $enrollment->toApiArray())
                ->values()
                ->all();
        }

        return $payload;
    }
}
