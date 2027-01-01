<?php

namespace App\Features\Evaluation\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Read model for /admin/evaluation: latest run, results, history, live judged answers. */
class EvaluationReport
{
    public function latestRun(): ?object
    {
        return DB::table('eval_runs')->orderByDesc('started_at')->orderByDesc('id')->first();
    }

    /** True when an evaluation job is queued, running or waiting for retry. */
    public function evaluationPending(): bool
    {
        return DB::table('worker_jobs')
            ->where('type', 'evaluation')
            ->whereIn('status', ['queued', 'running', 'retry'])
            ->exists();
    }

    public function resultsFor(?object $run): Collection
    {
        return $run
            ? DB::table('eval_results')->where('run_id', $run->id)->orderBy('idx')->get()
            : collect();
    }

    public function history(int $limit = 15): Collection
    {
        return DB::table('eval_runs')->orderByDesc('started_at')->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * Real questions people asked on the website, with the live judge scores.
     *
     * @return array{rows: list<array<string, mixed>>, stats: array<string, mixed>}
     */
    public function liveJudged(int $limit = 200, int $shown = 20): array
    {
        $limit = max(1, (int) $limit);
        $live = DB::select(
            "SELECT a.id, a.judge_score, a.judge_feedback, a.created_at, a.latency_ms, a.content AS answer,
                    (SELECT u.content FROM chat_messages u
                      WHERE u.session_id = a.session_id AND u.role = 'user' AND u.id < a.id
                      ORDER BY u.id DESC LIMIT 1) AS question
               FROM chat_messages a
              WHERE a.role = 'assistant' AND a.judge_score IS NOT NULL
              ORDER BY a.id DESC LIMIT ?",
            [$limit]
        );

        $liveRows = [];
        $sum = ['groundedness' => 0.0, 'relevance' => 0.0, 'clarity' => 0.0, 'overall' => 0.0];
        $cnt = ['groundedness' => 0, 'relevance' => 0, 'clarity' => 0, 'overall' => 0];
        $pass = 0;
        foreach ($live as $row) {
            $fb = json_decode((string) $row->judge_feedback, true) ?: [];
            $item = [
                'question' => $row->question ?: '(question not found)',
                'answer' => $row->answer,
                'overall' => $row->judge_score !== null ? (float) $row->judge_score : (isset($fb['overall']) ? (float) $fb['overall'] : null),
                'groundedness' => isset($fb['groundedness']) ? (float) $fb['groundedness'] : null,
                'relevance' => isset($fb['relevance']) ? (float) $fb['relevance'] : null,
                'clarity' => isset($fb['clarity']) ? (float) $fb['clarity'] : null,
                'reason' => (string) ($fb['explanation'] ?? ''),
                'created_at' => $row->created_at,
            ];
            if ($item['overall'] !== null) {
                $sum['overall'] += $item['overall'];
                $cnt['overall']++;
                if ($item['overall'] >= 7.0) {
                    $pass++;
                }
            }
            foreach (['groundedness', 'relevance', 'clarity'] as $k) {
                if ($item[$k] !== null) {
                    $sum[$k] += $item[$k];
                    $cnt[$k]++;
                }
            }
            $liveRows[] = $item;
        }

        $stats = [
            'total' => count($liveRows),
            'judged' => $cnt['overall'],
            'pass_rate' => $cnt['overall'] ? round(100.0 * $pass / $cnt['overall'], 1) : null,
            'overall' => $cnt['overall'] ? round($sum['overall'] / $cnt['overall'], 1) : null,
            'groundedness' => $cnt['groundedness'] ? round($sum['groundedness'] / $cnt['groundedness'], 1) : null,
            'relevance' => $cnt['relevance'] ? round($sum['relevance'] / $cnt['relevance'], 1) : null,
            'clarity' => $cnt['clarity'] ? round($sum['clarity'] / $cnt['clarity'], 1) : null,
        ];

        return ['rows' => array_slice($liveRows, 0, $shown), 'stats' => $stats];
    }
}
