<?php

namespace App\Features\Ai\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Single HTTP client for the internal Python AI service.
 * URL, internal token and timeouts live in one place.
 */
class AiClient
{
    public static function url(string $path): string
    {
        return rtrim((string) config('afh.chat.url'), '/').$path;
    }

    /** @return array<string, string> */
    public static function headers(): array
    {
        return [
            'X-Internal-Token' => (string) config('afh.chat.token'),
            'Accept' => 'application/json',
        ];
    }

    public static function get(string $path, int $timeout = 5): Response
    {
        return Http::timeout($timeout)->withHeaders(self::headers())->get(self::url($path));
    }

    public static function post(string $path, array $body = [], int $timeout = 15): Response
    {
        return Http::timeout($timeout)->withHeaders(self::headers())->post(self::url($path), $body);
    }

    public static function postJson(string $path, string $json, int $timeout = 120): Response
    {
        return Http::timeout($timeout)->withHeaders(self::headers())
            ->withBody($json, 'application/json')->post(self::url($path));
    }

    /** @return array{status: string, chunks: int, documents: int} */
    public static function health(): array
    {
        try {
            $res = self::get('/health', 4);
            $data = $res->successful() ? (array) ($res->json() ?? []) : [];

            return [
                'status' => $res->successful() ? 'online' : 'error',
                'chunks' => (int) ($data['chunks'] ?? 0),
                'documents' => (int) ($data['documents'] ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['status' => 'offline', 'chunks' => 0, 'documents' => 0];
        }
    }
}
