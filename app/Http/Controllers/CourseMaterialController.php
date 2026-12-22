<?php

namespace App\Http\Controllers;

use App\Enums\ChapterFileType;
use App\Http\Requests\StorePdfFileRequest;
use App\Http\Requests\StoreVideoRequest;
use App\Models\Chapter;
use App\Models\PdfFile;
use App\Models\Video;
use App\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseMaterialController extends Controller
{
    public function indexVideos(Request $request, Chapter $chapter): JsonResponse
    {
        if (! CourseAccess::canWatchVideo($request->user(), $chapter->course)) {
            return CourseAccess::forbidden();
        }

        return response()->json([
            'videos' => $chapter->videos->map(fn (Video $video) => $video->toApiArray())->all(),
        ]);
    }

    public function showVideo(Request $request, Video $video): JsonResponse
    {
        $video->loadMissing('chapter.course');

        if (! CourseAccess::canWatchVideo($request->user(), $video->chapter->course)) {
            return CourseAccess::forbidden();
        }

        return response()->json([
            'video' => $video->toApiArray(),
        ]);
    }

    public function streamVideo(Request $request, Video $video): StreamedResponse|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $video->loadMissing('chapter.course');
        $user = $request->user() ?? auth('sanctum')->user();
        $signed = $request->hasValidSignature();

        if (! $signed && ($user === null || ! CourseAccess::canWatchVideo($user, $video->chapter->course))) {
            return CourseAccess::forbidden();
        }

        if ($video->path && Storage::disk('public')->exists($video->path)) {
            return Storage::disk('public')->response($video->path, $video->title, [
                'Accept-Ranges' => 'bytes',
                'Content-Disposition' => 'inline',
            ]);
        }

        if (is_string($video->url) && $video->url !== '') {
            return redirect()->away($video->url);
        }

        return response()->json([
            'message' => 'ملف الفيديو غير موجود.',
        ], 404);
    }

    public function storeVideo(StoreVideoRequest $request, Chapter $chapter): JsonResponse
    {
        $video = $chapter->videos()->create([
            'title' => $request->string('title')->toString(),
            'path' => $request->file('file')->store($this->videoDirectory($chapter), 'public'),
            'url' => null,
            'sort_order' => $request->integer('sort_order'),
        ]);

        return response()->json([
            'video' => $video->toApiArray(),
        ], 201);
    }

    public function updateVideo(StoreVideoRequest $request, Video $video): JsonResponse
    {
        $attributes = [
            'title' => $request->string('title')->toString(),
            'sort_order' => $request->integer('sort_order'),
        ];

        if ($request->hasFile('file')) {
            if ($video->path) {
                Storage::disk('public')->delete($video->path);
            }

            $attributes['path'] = $request->file('file')->store($this->videoDirectory($video->chapter), 'public');
            $attributes['url'] = null;
        }

        $video->update($attributes);

        return response()->json([
            'video' => $video->toApiArray(),
        ]);
    }

    public function destroyVideo(Request $request, Video $video): JsonResponse
    {
        if (! CourseAccess::canManage($request->user(), $video->chapter->course)) {
            return CourseAccess::forbidden();
        }

        if ($video->path) {
            Storage::disk('public')->delete($video->path);
        }

        $video->delete();

        return response()->json([
            'message' => 'تم حذف الفيديو.',
        ]);
    }

    public function indexFiles(Request $request, Chapter $chapter): JsonResponse
    {
        if (! CourseAccess::canWatchVideo($request->user(), $chapter->course)) {
            return CourseAccess::forbidden();
        }

        return response()->json([
            'files' => $chapter->files->map(fn (PdfFile $file) => $file->toApiArray())->all(),
        ]);
    }

    public function downloadFile(Request $request, PdfFile $chapterFile): StreamedResponse|JsonResponse
    {
        $chapterFile->loadMissing('chapter.course');
        $user = $request->user() ?? auth('sanctum')->user();
        $signed = $request->hasValidSignature();

        if (! $signed && ($user === null || ! CourseAccess::canWatchVideo($user, $chapterFile->chapter->course))) {
            return CourseAccess::forbidden();
        }

        if (! $chapterFile->path || ! Storage::disk('public')->exists($chapterFile->path)) {
            return response()->json([
                'message' => 'الملف غير موجود.',
            ], 404);
        }

        return Storage::disk('public')->response($chapterFile->path, $chapterFile->title, [
            'Content-Disposition' => 'inline',
        ]);
    }

    public function storeFile(StorePdfFileRequest $request, Chapter $chapter): JsonResponse
    {
        $type = ChapterFileType::from($request->string('type')->toString());
        $extension = strtolower($request->file('file')->getClientOriginalExtension());

        if (! $this->extensionMatches($type, $extension)) {
            return response()->json([
                'message' => 'امتداد الملف لا يطابق نوعه.',
            ], 422);
        }

        $path = $request->file('file')->store(
            "courses/{$chapter->course_id}/chapters/{$chapter->id}/files",
            'public',
        );

        $file = $chapter->files()->create([
            'title' => $request->string('title')->toString(),
            'type' => $type,
            'path' => $path,
        ]);

        return response()->json([
            'file' => $file->toApiArray(),
        ], 201);
    }

    public function updateFile(StorePdfFileRequest $request, PdfFile $chapterFile): JsonResponse
    {
        $type = ChapterFileType::from($request->string('type')->toString());
        $attributes = [
            'title' => $request->string('title')->toString(),
            'type' => $type,
        ];

        if ($request->hasFile('file')) {
            $extension = strtolower($request->file('file')->getClientOriginalExtension());

            if (! $this->extensionMatches($type, $extension)) {
                return response()->json([
                    'message' => 'امتداد الملف لا يطابق نوعه.',
                ], 422);
            }

            if ($chapterFile->path) {
                Storage::disk('public')->delete($chapterFile->path);
            }

            $attributes['path'] = $request->file('file')->store(
                "courses/{$chapterFile->chapter->course_id}/chapters/{$chapterFile->chapter_id}/files",
                'public',
            );
        }

        $chapterFile->update($attributes);

        return response()->json([
            'file' => $chapterFile->toApiArray(),
        ]);
    }

    public function destroyFile(Request $request, PdfFile $chapterFile): JsonResponse
    {
        if (! CourseAccess::canManage($request->user(), $chapterFile->chapter->course)) {
            return CourseAccess::forbidden();
        }

        if ($chapterFile->path) {
            Storage::disk('public')->delete($chapterFile->path);
        }

        $chapterFile->delete();

        return response()->json([
            'message' => 'تم حذف الملف.',
        ]);
    }

    private function canRead(Request $request, Chapter $chapter): bool
    {
        $user = $request->user();

        return CourseAccess::canManage($user, $chapter->course)
            || CourseAccess::canViewContent($user, $chapter->course);
    }

    private function videoDirectory(Chapter $chapter): string
    {
        return "courses/{$chapter->course_id}/chapters/{$chapter->id}/videos";
    }

    private function extensionMatches(ChapterFileType $type, string $extension): bool
    {
        return match ($type) {
            ChapterFileType::Pdf => $extension === 'pdf',
            ChapterFileType::Powerpoint => in_array($extension, ['ppt', 'pptx'], true),
        };
    }
}
