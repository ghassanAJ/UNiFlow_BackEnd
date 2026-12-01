<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class College extends Model
{
    /** @use HasFactory<\Database\Factories\CollegeFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    public function students(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function specializations(): HasMany
    {
        return $this->hasMany(Specialization::class)->orderBy('name');
    }

    /**
     * @return array{id: int, name: string, students_count: int, specializations_count: int}
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'students_count' => (int) ($this->students_count ?? $this->students()->count()),
            'specializations_count' => (int) ($this->specializations_count ?? $this->specializations()->count()),
        ];
    }
}
