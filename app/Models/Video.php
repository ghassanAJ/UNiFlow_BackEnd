<?php

namespace App\Models;

use App\Support\PublicUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Video extends Model
{
    /** @use HasFactory<\Database\Factories\VideoFactory> */
    use HasFactory;

    protected $fillable = [
        'chapter_id',
        'title',
        'url',
        'path',
        'sort_order',
    ];

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * @return array{id: int, title: string, sort_order: int, url: string|null}
     */
    public function toApiArray(): array
    {
        $url = $this->url;

        if (($url === null || $url === '') && $this->path) {
            $url = URL::temporarySignedRoute(
                'videos.stream',
                now()->addHours(12),
                ['video' => $this->id],
            );
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'sort_order' => $this->sort_order,
            'url' => PublicUrl::from($url),
        ];
    }
}
