<?php

namespace App\Http\Controllers;

use App\Services\UniFlowAiClient;
use App\Services\UniFlowAiSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function __construct(
        private UniFlowAiClient $client,
        private UniFlowAiSync $sync,
    ) {}

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'string', 'max:100'],
            'question' => ['required', 'string', 'max:4000'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        return $this->forward($request, '/api/chat', [
            'session_id' => $data['session_id'],
            'question' => $data['question'],
            'course_id' => isset($data['course_id']) ? (string) $data['course_id'] : null,
        ]);
    }

    public function quiz(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'topic' => ['nullable', 'string', 'max:255'],
            'num_questions' => ['nullable', 'integer', 'min:1', 'max:15'],
            'lecture_id' => ['nullable', 'integer', 'exists:chapters,id'],
        ]);

        return $this->forward($request, '/api/quiz', [
            'course_id' => isset($data['course_id']) ? (string) $data['course_id'] : null,
            'topic' => $data['topic'] ?? null,
            'num_questions' => $data['num_questions'] ?? 5,
            'lecture_id' => isset($data['lecture_id']) ? (string) $data['lecture_id'] : null,
        ]);
    }

    public function submitQuiz(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'chapter_id' => ['required', 'integer', 'exists:chapters,id'],
            'lecture_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'score_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'total_questions' => ['required', 'integer', 'min:1'],
            'correct_count' => ['required', 'integer', 'min:0'],
            'wrong_items' => ['nullable', 'array'],
            'answers' => ['nullable', 'array'],
            'generate_guidance' => ['nullable', 'boolean'],
        ]);

        return $this->forward($request, '/api/quiz/submit', [
            'course_id' => (string) $data['course_id'],
            'chapter_id' => (string) $data['chapter_id'],
            'lecture_id' => isset($data['lecture_id']) ? (string) $data['lecture_id'] : (string) $data['chapter_id'],
            'score_percent' => $data['score_percent'] ?? null,
            'total_questions' => $data['total_questions'],
            'correct_count' => $data['correct_count'],
            'wrong_items' => $data['wrong_items'] ?? [],
            'answers' => $data['answers'] ?? [],
            'generate_guidance' => $data['generate_guidance'] ?? true,
        ]);
    }

    public function guidanceImmediate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'attempt_id' => ['nullable', 'integer'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'score_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wrong_items' => ['nullable', 'array'],
        ]);

        return $this->forward($request, '/api/guidance/immediate', [
            'attempt_id' => $data['attempt_id'] ?? null,
            'course_id' => isset($data['course_id']) ? (string) $data['course_id'] : null,
            'chapter_id' => isset($data['chapter_id']) ? (string) $data['chapter_id'] : null,
            'score_percent' => $data['score_percent'] ?? null,
            'wrong_items' => $data['wrong_items'] ?? [],
        ]);
    }

    public function guidanceWeekly(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        return $this->forward($request, '/api/guidance/weekly', [
            'course_id' => isset($data['course_id']) ? (string) $data['course_id'] : null,
            'days' => $data['days'] ?? 7,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function forward(Request $request, string $path, array $payload): JsonResponse
    {
        $user = $request->user();
        $this->sync->syncStudent($user);

        $payload['student_id'] = (string) $user->id;
        $payload = array_filter($payload, fn ($value) => $value !== null);

        try {
            $result = $this->client->forward($path, $payload);
        } catch (\Throwable) {
            return response()->json([
                'message' => 'خدمة الذكاء الاصطناعي غير متاحة حالياً.',
            ], 503);
        }

        if (is_array($result['body'])) {
            return response()->json($result['body'], $result['status']);
        }

        return response()->json([
            'message' => 'تعذر قراءة رد خدمة الذكاء الاصطناعي.',
        ], 502);
    }
}
