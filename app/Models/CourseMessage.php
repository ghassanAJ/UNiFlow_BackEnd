<?php

namespace App\Models;

use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseMessage extends Model
{
    /** @use HasFactory<\Database\Factories\CourseMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'course_id',
        'user_id',
        'body',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(?User $viewer = null): array
    {
        $this->loadMissing(['sender.studentProfile', 'sender.teacherProfile']);
        $sender = $this->sender;

        return [
            'id' => $this->id,
            'body' => $this->body,
            'sent_at' => $this->created_at?->toIso8601String(),
            'mine' => $viewer !== null && $sender->is($viewer),
            'sender' => [
                'id' => $sender->id,
                'name' => $sender->studentProfile->name
                    ?? $sender->teacherProfile->name
                    ?? $sender->name,
                'role' => $sender->role->value,
                'photo' => PublicUrl::from($sender->teacherProfile->photo ?? null),
            ],
        ];
    }
}
