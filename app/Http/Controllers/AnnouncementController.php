<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        $announcement = Announcement::query()->create($request->validated());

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
        $announcement->update($request->validated());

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
}
