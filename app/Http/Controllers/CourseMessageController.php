<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseMessageRequest;
use App\Models\Course;
use App\Models\CourseMessage;
use App\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseMessageController extends Controller
{
    public function index(Request $request, Course $course): JsonResponse
    {
        if (! CourseAccess::canChat($request->user(), $course)) {
            return $this->chatForbidden();
        }

        $limit = min(50, max(1, $request->integer('limit', 30)));
        $query = $course->messages()->with(['sender.studentProfile', 'sender.teacherProfile']);

        if ($request->filled('after_id')) {
            $messages = (clone $query)
                ->where('id', '>', $request->integer('after_id'))
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } elseif ($request->filled('before_id')) {
            $messages = (clone $query)
                ->where('id', '<', $request->integer('before_id'))
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->sortBy('id')
                ->values();
        } else {
            $messages = (clone $query)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->sortBy('id')
                ->values();
        }

        $oldestId = $course->messages()->min('id');

        return response()->json([
            'messages' => $messages
                ->map(fn (CourseMessage $message) => $message->toApiArray($request->user()))
                ->values()
                ->all(),
            'meta' => [
                'limit' => $limit,
                'oldest_id' => $messages->first()?->id,
                'newest_id' => $messages->last()?->id,
                'has_older' => $messages->isNotEmpty() && $oldestId !== null && $messages->first()->id > $oldestId,
            ],
        ]);
    }

    public function store(StoreCourseMessageRequest $request, Course $course): JsonResponse
    {
        if (! CourseAccess::canChat($request->user(), $course)) {
            return $this->chatForbidden();
        }

        $body = trim($request->string('body')->toString());

        if ($body === '') {
            return response()->json([
                'message' => 'نص الرسالة مطلوب.',
            ], 422);
        }

        $message = $course->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $body,
        ]);

        return response()->json([
            'message' => $message->toApiArray($request->user()),
        ], 201);
    }

    public function destroy(Request $request, Course $course, CourseMessage $courseMessage): JsonResponse
    {
        if ($courseMessage->course_id !== $course->id) {
            abort(404);
        }

        if (! CourseAccess::canChat($request->user(), $course)) {
            return $this->chatForbidden();
        }

        if ($courseMessage->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json([
                'message' => 'يمكنك حذف رسائلك فقط.',
            ], 403);
        }

        $courseMessage->delete();

        return response()->json([
            'message' => 'تم حذف الرسالة.',
        ]);
    }

    private function chatForbidden(): JsonResponse
    {
        return response()->json([
            'message' => 'شات هذه المادة متاح فقط للطالب المسجّل فيها ولمدرّسها وللأدمن.',
        ], 403);
    }
}
