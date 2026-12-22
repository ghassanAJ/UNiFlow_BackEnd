<?php

namespace App\Models;

use App\Enums\ChapterFileType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class PdfFile extends Model
{
    /** @use HasFactory<\Database\Factories\PdfFileFactory> */
    use HasFactory;

    protected $fillable = [
        'chapter_id',
        'title',
        'type',
        'path',
    ];

    protected function casts(): array
    {
        return [
            'type' => ChapterFileType::class,
        ];
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * @return array{id: int, title: string, url: string|null}
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type?->value ?? ChapterFileType::Pdf->value,
            'url' => $this->path ? URL::temporarySignedRoute(
                'chapter-files.download',
                now()->addHours(12),
                ['chapterFile' => $this->id],
            ) : null,
        ];
    }
}
