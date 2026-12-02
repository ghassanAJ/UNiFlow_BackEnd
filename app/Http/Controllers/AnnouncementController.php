<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Announcement::query()->orderByDesc('published_at')->orderByDesc('id');

        if (! $request->user()->isAdmin()) {
            $query->visibleNow();
        }

        return response()->json([
            'announcements' => $query->get()
                ->map(fn (Announcement $announcement) => $announcement->toApiArray())
                ->all(),
        ]);
    }

    public function store(AnnouncementRequest $request): JsonResponse
    {
        $announcement = Announcement::query()->create($this->attributes($request));

        return response()->json([
            'announcement' => $announcement->toApiArray(),
        ], 201);
    }

    public function show(Request $request, Announcement $announcement): JsonResponse
    {
        if (! $request->user()->isAdmin() && ! $announcement->isVisible()) {
            abort(404);
        }

        return response()->json([
            'announcement' => $announcement->toApiArray(),
        ]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $announcement->update($this->attributes($request));

        return response()->json([
            'announcement' => $announcement->toApiArray(),
        ]);
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $announcement->delete();

        return response()->json([
            'message' => 'تم حذف الإعلان.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(AnnouncementRequest $request): array
    {
        $attributes = collect($request->validated())->except(['image'])->all();

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('announcements', 'public');
            $attributes['image_url'] = url(Storage::disk('public')->url($path));
        }

        return $attributes;
    }
}
