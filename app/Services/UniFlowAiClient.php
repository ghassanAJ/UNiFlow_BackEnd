<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class UniFlowAiClient
{
    public function enabled(): bool
    {
        return (bool) config('services.uniflow_ai.enabled');
    }

    public function upsertCourse(string $courseId, string $title): void
    {
        $this->send(fn () => $this->http()->put($this->url("/courses/{$courseId}"), [
            'title' => $title,
        ]));
    }

    /**
     * @param  list<string>  $courseIds
     */
    public function upsertStudent(string $studentId, string $name, array $courseIds): void
    {
        $this->send(fn () => $this->http()->put($this->url("/students/{$studentId}"), [
            'name' => $name,
            'courses' => array_values($courseIds),
        ]));
    }

    public function deleteStudent(string $studentId): void
    {
        $this->send(fn () => $this->http()->delete($this->url("/students/{$studentId}")), [404]);
    }

    public function ingest(string $courseId, string $lectureId, string $absolutePath, string $filename): void
    {
        $this->send(function () use ($courseId, $lectureId, $absolutePath, $filename) {
            return $this->http()
                ->attach('file', file_get_contents($absolutePath), $filename)
                ->post($this->url('/ingest'), [
                    'course_id' => $courseId,
                    'lecture_id' => $lectureId,
                ]);
        });
    }

    public function deleteLecture(string $courseId, string $lectureId): void
    {
        $this->send(fn () => $this->http()->delete($this->url("/lectures/{$courseId}/{$lectureId}")));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: int, body: array<string, mixed>|string}
     */
    public function forward(string $path, array $payload): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('UniFlow AI is disabled.');
        }

        $response = $this->http()->post($this->url($path), $payload);

        $json = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($json) ? $json : $response->body(),
        ];
    }

    public function health(): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        try {
            return $this->http()->get($this->url('/health'))->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->connectTimeout((int) config('services.uniflow_ai.connect_timeout'))
            ->timeout((int) config('services.uniflow_ai.timeout'));
    }

    private function url(string $path): string
    {
        return config('services.uniflow_ai.url').$path;
    }

    /**
     * @param  list<int>  $allowedFailures
     */
    private function send(callable $request, array $allowedFailures = []): void
    {
        if (! $this->enabled()) {
            return;
        }

        try {
            /** @var Response $response */
            $response = $request();
        } catch (\Throwable $exception) {
            Log::warning('UniFlow AI request failed.', [
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        if ($response->successful() || in_array($response->status(), $allowedFailures, true)) {
            return;
        }

        Log::warning('UniFlow AI request was rejected.', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);
    }
}
