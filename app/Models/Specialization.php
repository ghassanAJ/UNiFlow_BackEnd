<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialization extends Model
{
    /** @use HasFactory<\Database\Factories\SpecializationFactory> */
    use HasFactory;

    protected $fillable = [
        'college_id',
        'name',
    ];

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * @return array{id: int, name: string, college: array{id: int, name: string}, courses_count: int}
     */
    public function toApiArray(): array
    {
        $this->loadMissing('college');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'college' => [
                'id' => $this->college->id,
                'name' => $this->college->name,
            ],
            'courses_count' => (int) ($this->courses_count ?? $this->courses()->count()),
        ];
    }
}
