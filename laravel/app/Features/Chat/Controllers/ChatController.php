<?php

namespace App\Features\Chat\Controllers;

use App\Features\Ai\Services\AiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public chat proxy. All AI work stays in the Python service (internal network);
 * this only forwards the request with the shared internal token.
 */
class ChatController extends Controller
{
    public function chat(Request $request): Response
    {
        $payload = $request->json()->all();
        if (! is_array($payload)) {
            return response()->json(['detail' => 'Invalid JSON body'], 400);
        }
        $rawQuery = $payload['query'] ?? '';
        $rawSession = $payload['session_id'] ?? 'anon';
        if (! is_string($rawQuery)) {
            return response()->json(['detail' => 'Invalid JSON body'], 400);
        }
        $query = trim($rawQuery);
        $session = is_string($rawSession) ? $rawSession : 'anon';
        if ($query === '') {
            return response()->json(['detail' => 'A question is required'], 400);
        }
        $body = json_encode([
            'query' => mb_substr($query, 0, 1200),
            'session_id' => mb_substr(preg_replace('/[^A-Za-z0-9_-]/', '', $session), 0, 64) ?: 'anon',
        ]);

        $stream = $request->query('stream', '1') !== '0';

        if (! $stream) {
            try {
                $res = AiClient::postJson('/chat?stream=0', $body, 120);
            } catch (\Throwable $e) {
                return response()->json(['status' => 'failed', 'message' => 'The AI assistant is unavailable right now. Please call 042-35459806.'], 503);
            }

            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        }

        $url = AiClient::url('/chat?stream=1');
        $headers = [
            'X-Internal-Token: '.config('afh.chat.token'),
            'X-Client-Ip: '.$request->ip(),
            'Content-Type: application/json',
            'Accept: application/json, text/event-stream',
        ];

        return new StreamedResponse(function () use ($url, $headers, $body) {
            @ini_set('zlib.output_compression', '0');
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => 180,
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) {
                    echo $chunk;
                    flush();

                    return strlen($chunk);
                },
            ]);
            curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            if ($code === 0 || $code >= 500) {
                echo "event: error\ndata: ".json_encode(['message' => 'I could not reach the knowledge base just now. Please call 042-35459806 or use the contact form, and our team will help you directly.'])."\n\n";
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=utf-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function health(): JsonResponse
    {
        $health = AiClient::health();
        if ($health['status'] !== 'online') {
            return response()->json(['status' => 'unavailable'], 503);
        }

        return response()->json([
            'status' => 'ok',
            'chunks' => $health['chunks'],
            'documents' => $health['documents'],
        ]);
    }
}
