@extends('admin.layout')
@section('title', 'Evaluation')
@section('heading', 'AI accuracy evaluation')
@section('sub', 'A fixed set of questions is sent to Fatima Care AI. Each answer is checked for the expected facts and scored by an LLM judge. LangSmith records the same runs when an API key is set.')

@section('content')
@php
  $running = $latest && $latest->status === 'running';
@endphp

@if ($running)
  <meta http-equiv="refresh" content="5">
@endif

<div class="panel">
  <div class="panel-head">
    <h2>Run an evaluation</h2>
    <span class="spacer"></span>
    <span class="chip">AI service: {{ $ai }}</span>
    <form method="post" action="/admin/evaluation/run">
      @csrf
      <button class="btn btn--primary btn--sm" type="submit" @disabled($running)>
        {{ $running ? 'Evaluation running…' : 'Run evaluation now' }}
      </button>
    </form>
  </div>
  <div class="panel-body">
    @if ($running)
      <p class="admin-msg" style="margin:0">A run is in progress. This page refreshes every 5 seconds and shows the results when the run finishes.</p>
    @else
      <p class="admin-msg" style="margin:0">
        The test set has <b>15</b> questions on location, contact, capacity, services, safety, policy and teaching — three of them are hard questions that mix facts from different parts of the dossier.
        A run takes about three minutes because every question is answered and then judged by the AI model.
      </p>
    @endif
  </div>
</div>

@if ($latest)
  @if ($latest->status === 'failed')
    <div class="flash flash--err" role="alert">
      The last evaluation failed: {{ $latest->error ?: 'unknown error' }}
    </div>
  @endif

  @if ($latest->status === 'done')
    @php
      $backendLabel = str_starts_with((string) $latest->backend, 'langsmith')
          ? ($latest->langsmith_url ? 'LangSmith cloud' : 'LangSmith local')
          : ucfirst($latest->backend ?: 'local');
    @endphp
    <h2 style="margin:22px 0 10px;font-size:1.15rem">Latest run
      <small style="font-weight:400;color:var(--muted)">· {{ $latest->finished_at ?: $latest->started_at }} UTC · {{ $backendLabel }}</small>
    </h2>
    <div class="admin-stats">
      <div class="admin-stat"><span>Overall accuracy</span><b>{{ number_format((float) $latest->accuracy, 1) }}%</b><small>{{ $latest->passed }}/{{ $latest->total }} questions passed</small></div>
      <div class="admin-stat"><span>Fact match</span><b>{{ number_format((float) $latest->fact_accuracy, 1) }}%</b><small>expected facts in the answer</small></div>
      <div class="admin-stat"><span>Judge accuracy</span><b>{{ $latest->judge_accuracy !== null ? number_format((float) $latest->judge_accuracy, 1).'%' : '—' }}</b><small>LLM verdict: correct</small></div>
      <div class="admin-stat"><span>Groundedness</span><b>{{ $latest->groundedness !== null ? number_format((float) $latest->groundedness, 1).'/10' : '—' }}</b><small>claims supported by records</small></div>
      <div class="admin-stat"><span>Relevance</span><b>{{ $latest->relevance !== null ? number_format((float) $latest->relevance, 1).'/10' : '—' }}</b><small>answers the question</small></div>
      <div class="admin-stat"><span>Clarity</span><b>{{ $latest->clarity !== null ? number_format((float) $latest->clarity, 1).'/10' : '—' }}</b><small>plain and well structured</small></div>
      <div class="admin-stat"><span>Avg. judge score</span><b>{{ $latest->overall !== null ? number_format((float) $latest->overall, 1).'/10' : '—' }}</b><small>groundedness + relevance + clarity</small></div>
      <div class="admin-stat"><span>LangSmith</span><b style="font-size:1rem">{{ $latest->langsmith_url ? 'Recorded on cloud' : (str_starts_with((string) $latest->backend, 'langsmith') ? 'Ran locally' : 'Not used') }}</b>
        <small>
          @if ($latest->langsmith_url)
            <a href="{{ $latest->langsmith_url }}" target="_blank" rel="noopener">Open experiment ↗</a>
          @elseif (str_starts_with((string) $latest->backend, 'langsmith'))
            {{ $latest->experiment_name ?: 'afh-eval' }} · add LANGSMITH_API_KEY to upload
          @else
            local evaluator only
          @endif
        </small>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Per-question results</h2></div>
      <div class="panel-body panel-body--flush">
        <div class="table-wrap">
          <table class="data">
            <thead>
              <tr>
                <th>Question</th>
                <th>Fact check</th>
                <th>Judge</th>
                <th>Grounded</th>
                <th>Relevant</th>
                <th>Clarity</th>
                <th>Overall</th>
                <th>Latency</th>
              </tr>
            </thead>
            <tbody>
            @foreach ($results as $r)
              <tr>
                <td>
                  <b>{{ $r->question }}</b>
                  @if ($r->degraded)<br><small style="color:#8a1a1a">model unavailable — extractive answer used</small>@endif
                  <details style="margin-top:4px">
                    <summary style="cursor:pointer;font-size:.8rem;color:var(--muted)">Show answer</summary>
                    <div style="white-space:pre-wrap;font-size:.82rem;margin-top:6px;max-width:720px">{{ $r->answer }}</div>
                    <div style="font-size:.78rem;color:var(--muted);margin-top:6px"><b>Expected:</b> {{ $r->expected }}</div>
                    @if ($r->correctness_reason)
                      <div style="font-size:.78rem;color:var(--muted);margin-top:3px"><b>Judge note:</b> {{ $r->correctness_reason }}</div>
                    @endif
                  </details>
                </td>
                <td>
                  @if ($r->fact_match)
                    <span class="flash flash--ok" style="display:inline-block;padding:2px 8px;margin:0;font-size:.78rem">Pass</span>
                  @else
                    <span class="flash flash--err" style="display:inline-block;padding:2px 8px;margin:0;font-size:.78rem">Miss</span>
                  @endif
                  <br><small>{{ (int) round(((float) $r->fact_score) * 100) }}%</small>
                </td>
                <td>
                  @if ($r->correct === null)
                    <small>—</small>
                  @elseif ($r->correct == 1)
                    <span class="flash flash--ok" style="display:inline-block;padding:2px 8px;margin:0;font-size:.78rem">Correct</span>
                  @else
                    <span class="flash flash--err" style="display:inline-block;padding:2px 8px;margin:0;font-size:.78rem">Wrong</span>
                  @endif
                </td>
                <td>{{ $r->groundedness !== null ? number_format((float) $r->groundedness, 1) : '—' }}</td>
                <td>{{ $r->relevance !== null ? number_format((float) $r->relevance, 1) : '—' }}</td>
                <td>{{ $r->clarity !== null ? number_format((float) $r->clarity, 1) : '—' }}</td>
                <td><b>{{ $r->overall !== null ? number_format((float) $r->overall, 1) : '—' }}</b></td>
                <td>{{ $r->latency_ms ? number_format($r->latency_ms / 1000, 1).' s' : '—' }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @elseif ($running)
    <div class="flash flash--ok" role="status">Evaluation running… results appear here automatically.</div>
  @endif
@else
  <div class="panel">
    <div class="panel-head"><h2>No evaluations yet</h2></div>
    <div class="panel-body">
      <p class="admin-msg" style="margin:0">Press <b>Run evaluation now</b> above. The chatbot will answer 15 test questions and each answer is scored.</p>
    </div>
  </div>
@endif

<div class="panel">
    <div class="panel-head"><h2>Real questions from the website</h2><span class="spacer"></span><span class="chip">Live judge</span></div>
    <div class="panel-body">
      @if ($liveStats['judged'])
        <div class="admin-stats" style="margin-bottom:0">
          <div class="admin-stat"><span>Judged answers</span><b>{{ $liveStats['judged'] }}</b><small>real chat answers scored</small></div>
          <div class="admin-stat"><span>Pass rate</span><b>{{ number_format((float) $liveStats['pass_rate'], 1) }}%</b><small>judge score 7 or more</small></div>
          <div class="admin-stat"><span>Avg. overall</span><b>{{ number_format((float) $liveStats['overall'], 1) }}/10</b><small>live answers</small></div>
          <div class="admin-stat"><span>Groundedness</span><b>{{ $liveStats['groundedness'] !== null ? number_format($liveStats['groundedness'], 1).'/10' : '—' }}</b><small>supported by records</small></div>
          <div class="admin-stat"><span>Relevance</span><b>{{ $liveStats['relevance'] !== null ? number_format($liveStats['relevance'], 1).'/10' : '—' }}</b><small>answers the question</small></div>
          <div class="admin-stat"><span>Clarity</span><b>{{ $liveStats['clarity'] !== null ? number_format($liveStats['clarity'], 1).'/10' : '—' }}</b><small>plain and clear</small></div>
        </div>
      @else
        <p class="admin-msg" style="margin:0">No judged live answers yet. Every chat answer is scored by the judge right after it is sent; the scores show here.</p>
      @endif
    </div>
    @if (count($live))
      <div class="panel-body panel-body--flush">
        <div class="table-wrap">
          <table class="data">
            <thead><tr><th>Question asked</th><th>Score</th><th>Grounded</th><th>Relevant</th><th>Clarity</th><th>When (UTC)</th></tr></thead>
            <tbody>
            @foreach ($live as $l)
              <tr>
                <td>
                  <b>{{ \Illuminate\Support\Str::limit($l['question'], 140) }}</b>
                  <details style="margin-top:4px">
                    <summary style="cursor:pointer;font-size:.8rem;color:var(--muted)">Show answer</summary>
                    <div style="white-space:pre-wrap;font-size:.82rem;margin-top:6px;max-width:720px">{{ $l['answer'] }}</div>
                    @if ($l['reason'])
                      <div style="font-size:.78rem;color:var(--muted);margin-top:4px"><b>Judge note:</b> {{ $l['reason'] }}</div>
                    @endif
                  </details>
                </td>
                <td><b>{{ $l['overall'] !== null ? number_format($l['overall'], 1) : '—' }}</b></td>
                <td>{{ $l['groundedness'] !== null ? number_format($l['groundedness'], 1) : '—' }}</td>
                <td>{{ $l['relevance'] !== null ? number_format($l['relevance'], 1) : '—' }}</td>
                <td>{{ $l['clarity'] !== null ? number_format($l['clarity'], 1) : '—' }}</td>
                <td>{{ $l['created_at'] }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif
</div>

@if ($history->count())
  <div class="panel">
    <div class="panel-head"><h2>Run history</h2></div>
    <div class="panel-body panel-body--flush">
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>Started (UTC)</th><th>Status</th><th>Backend</th><th>Accuracy</th><th>Passed</th><th>Fact match</th><th>Judge accuracy</th><th>Avg. score</th></tr></thead>
          <tbody>
          @foreach ($history as $h)
            <tr>
              <td>{{ $h->started_at }}</td>
              <td>{{ ucfirst($h->status) }}</td>
              <td>{{ str_starts_with((string) $h->backend, 'langsmith') ? ($h->langsmith_url ? 'LangSmith cloud' : 'LangSmith local') : ucfirst($h->backend ?: 'local') }}</td>
              <td>{{ $h->accuracy !== null ? number_format((float) $h->accuracy, 1).'%' : '—' }}</td>
              <td>{{ $h->status === 'done' ? $h->passed.'/'.$h->total : '—' }}</td>
              <td>{{ $h->fact_accuracy !== null ? number_format((float) $h->fact_accuracy, 1).'%' : '—' }}</td>
              <td>{{ $h->judge_accuracy !== null ? number_format((float) $h->judge_accuracy, 1).'%' : '—' }}</td>
              <td>{{ $h->overall !== null ? number_format((float) $h->overall, 1).'/10' : '—' }}</td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endif

<div class="panel">
  <div class="panel-head"><h2>How accuracy is measured</h2></div>
  <div class="panel-body">
    <p class="admin-msg" style="line-height:1.8;margin:0">
      <b>Accuracy</b> is the share of questions that pass both checks: the expected facts appear in the answer, and the LLM judge marks it correct.
      <b>Fact match</b> looks for required words from the hospital's records (for example “Raiwind” and “Lahore” for the location question).
      <b>Groundedness, relevance and clarity</b> are scored 0–10 by the judge model, which reads the same records the chatbot received.
      <b>LangSmith</b> (LangChain's evaluation tool) runs every test-set evaluation: the <code>langsmith</code> package's <code>evaluate()</code> executes the dataset and evaluators locally on this server, with no cloud account needed. Add <code>LANGSMITH_API_KEY</code> to the <code>.env</code> file and restart to also upload each run to smith.langchain.com.
      <b>Real questions</b> are judged live: right after the chatbot sends an answer to a real visitor, the judge model scores it and the result is saved with that conversation.
    </p>
  </div>
</div>
@endsection
