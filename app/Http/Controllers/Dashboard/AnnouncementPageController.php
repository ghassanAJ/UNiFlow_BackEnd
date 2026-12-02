<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AnnouncementPageController extends Controller
{
    public function index(): View
    {
        return view('dashboard.announcements', [
            'announcements' => Announcement::query()->orderByDesc('published_at')->orderByDesc('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.announcement-form', ['announcement' => null]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        Announcement::query()->create($this->attributes($request));

        return redirect()->route('dashboard.announcements.index')->with('status', __('dashboard.published_announcement'));
    }

    public function edit(Announcement $announcement): View
    {
        return view('dashboard.announcement-form', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->attributes($request));

        return redirect()->route('dashboard.announcements.index')->with('status', __('dashboard.updated_announcement'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('dashboard.announcements.index')->with('status', __('dashboard.deleted_announcement'));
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
