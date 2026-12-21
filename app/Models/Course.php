<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    /** @use HasFactory<\Database\Factories\CourseFactory> */
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'specialization_id',
        'title',
        'description',
        'image_url',
        'status',
        'type',
        'average_rating',
    ];

    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'type' => CourseType::class,
            'average_rating' => 'decimal:2',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('sort_order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class)->orderByDesc('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CourseMessage::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function isApprovedFor(User $user): bool
    {
        return $this->enrollments()
            ->where('user_id', $user->id)
            ->whereIn('status', [EnrollmentStatus::Studying, EnrollmentStatus::Passed])
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(?User $viewer = null, bool $includeContent = false): array
    {
        $this->loadMissing(['teacher.user', 'specialization.college']);

        $payload = [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'image_url' => PublicUrl::from($this->image_url),
            'status' => $this->status->value,
            'type' => $this->type->value,
            'average_rating' => $this->average_rating === null ? null : round((float) $this->average_rating, 2),
            'teacher' => $this->teacher->toApiArray(),
            'specialization' => [
                'id' => $this->specialization->id,
                'name' => $this->specialization->name,
                'college' => [
                    'id' => $this->specialization->college->id,
                    'name' => $this->specialization->college->name,
                ],
            ],
        ];

        if ($viewer?->isStudent()) {
            $payload['enrolled'] = $this->isApprovedFor($viewer);
            if ($payload['enrolled']) {
                $payload['progress'] = \App\Support\CourseProgress::for($viewer, $this);
            }
        }

        if ($includeContent) {
            $this->loadMissing(['chapters.videos', 'chapters.files', 'chapters.quiz']);
            $payload['chapters'] = $this->chapters
                ->map(fn (Chapter $chapter) => $chapter->toApiArray())
                ->all();
        }

        return $payload;
    }
}
