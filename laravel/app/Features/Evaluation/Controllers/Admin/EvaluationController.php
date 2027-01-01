<?php

namespace App\Features\Evaluation\Controllers\Admin;

use App\Features\Ai\Services\AiClient;
use App\Features\Evaluation\Services\EvaluationReport;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Chatbot accuracy evaluation.
 *
 * - Fixed test set: the Python service runs LangSmith's evaluate() locally
 *   (uploaded to smith.langchain.com when LANGSMITH_API_KEY is set).
 * - Live questions: every real answer from the chat widget is judged right after
 *   it is sent (services.rag_pipeline.stream_answer) and summarised here from chat_messages.
 */
class EvaluationController extends Controller
{
    public function index(EvaluationReport $report): View
    {
        $latest = $report->latestRun();
        $live = $report->liveJudged();
        $running = ($latest && $latest->status === 'running') || $report->evaluationPending();

        return view('admin.evaluation', [
            'latest' => $latest,
            'running' => $running,
            'results' => $report->resultsFor($latest),
            'history' => $report->history(),
            'live' => $live['rows'],
            'liveStats' => $live['stats'],
            'ai' => AiClient::health()['status'],
        ]);
    }

    public function run(): RedirectResponse
    {
        try {
            $res = AiClient::post('/evaluate', [], 15);

            if ($res->status() === 202) {
                return redirect('/admin/evaluation')->with('ok', 'Evaluation started. Questions are being answered and scored now — the page refreshes itself until the run finishes.');
            }
            if ($res->status() === 409) {
                return redirect('/admin/evaluation')->with('ok', 'An evaluation is already running. This page refreshes itself until it finishes.');
            }
            if ($res->status() === 400) {
                return back()->withErrors(['evaluation' => 'The knowledge base is empty. Upload a PDF under Knowledge first.']);
            }
            if ($res->status() === 401) {
                return back()->withErrors(['evaluation' => 'The AI service rejected the internal token. Check AFH_INTERNAL_TOKEN.']);
            }

            return back()->withErrors(['evaluation' => 'The AI service could not start the evaluation (HTTP '.$res->status().').']);
        } catch (\Throwable $e) {
            return back()->withErrors(['evaluation' => 'The AI service is unreachable right now.']);
        }
    }
}
