<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // admin username for the Laravel session guard
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username')->unique()->nullable();
            });
        }

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 160);
            $table->string('alt', 255)->default('');
            $table->string('caption', 255)->default('');
            $table->string('slot', 20)->default('landscape');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->string('lqip', 4000)->nullable();
            $table->json('variants');
            $table->string('source', 12)->default('seed'); // seed | upload
            $table->unsignedBigInteger('bytes')->default(0);
            $table->timestamps();
        });

        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->string('label', 200);
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->string('tag', 40)->default('News');
            $table->string('title', 160);
            $table->string('slug', 170)->unique();
            $table->text('body')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('published')->default(true);
            $table->date('published_on')->nullable();
            $table->timestamps();
        });

        // Shared with the Python RAG service. PostgreSQL + pgvector stores the
        // document chunks and embeddings; eval_runs/eval_results power the admin
        // evaluation page; worker_jobs/job_errors record background jobs.
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS documents (
  id TEXT PRIMARY KEY,
  filename TEXT NOT NULL,
  stored_path TEXT,
  status TEXT NOT NULL DEFAULT 'queued',
  error TEXT,
  page_count INTEGER,
  chunk_count INTEGER,
  uploaded_by TEXT,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL);

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS chunks (
  id BIGSERIAL PRIMARY KEY,
  document_id TEXT NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
  chunk_index INTEGER NOT NULL,
  content TEXT NOT NULL,
  embedding vector(768),
  meta JSONB,
  UNIQUE (document_id, chunk_index)
)
SQL);
        DB::statement('CREATE INDEX IF NOT EXISTS idx_chunks_doc ON chunks (document_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_chunks_embedding ON chunks USING hnsw (embedding vector_cosine_ops)');
        DB::statement("CREATE INDEX IF NOT EXISTS idx_chunks_content_fts ON chunks USING gin (to_tsvector('english', content))");

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS leads (
  id TEXT PRIMARY KEY,
  name TEXT,
  email TEXT,
  phone TEXT,
  company TEXT,
  message TEXT,
  source TEXT NOT NULL DEFAULT 'form',
  session_id TEXT,
  status TEXT NOT NULL DEFAULT 'new',
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL);

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS chat_messages (
  id BIGSERIAL PRIMARY KEY,
  session_id TEXT NOT NULL,
  role TEXT NOT NULL,
  content TEXT NOT NULL,
  judge_score DOUBLE PRECISION,
  judge_feedback TEXT,
  latency_ms INTEGER,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL);
        DB::statement('CREATE INDEX IF NOT EXISTS idx_chat_session ON chat_messages (session_id)');

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS eval_runs (
  id TEXT PRIMARY KEY,
  status TEXT NOT NULL DEFAULT 'running',
  backend TEXT,
  dataset TEXT,
  total INTEGER DEFAULT 0,
  passed INTEGER DEFAULT 0,
  accuracy DOUBLE PRECISION,
  fact_accuracy DOUBLE PRECISION,
  judge_accuracy DOUBLE PRECISION,
  groundedness DOUBLE PRECISION,
  relevance DOUBLE PRECISION,
  clarity DOUBLE PRECISION,
  overall DOUBLE PRECISION,
  langsmith_url TEXT,
  experiment_name TEXT,
  error TEXT,
  started_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at TIMESTAMPTZ
)
SQL);

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS eval_results (
  id BIGSERIAL PRIMARY KEY,
  run_id TEXT NOT NULL REFERENCES eval_runs(id) ON DELETE CASCADE,
  idx INTEGER,
  question TEXT,
  expected TEXT,
  answer TEXT,
  passed INTEGER DEFAULT 0,
  fact_match INTEGER DEFAULT 0,
  fact_score DOUBLE PRECISION,
  correct INTEGER,
  correctness_reason TEXT,
  groundedness DOUBLE PRECISION,
  relevance DOUBLE PRECISION,
  clarity DOUBLE PRECISION,
  overall DOUBLE PRECISION,
  latency_ms INTEGER,
  degraded INTEGER DEFAULT 0
)
SQL);
        DB::statement('CREATE INDEX IF NOT EXISTS idx_eval_results_run ON eval_results (run_id)');

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS worker_jobs (
  id TEXT PRIMARY KEY,
  type TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'queued',
  attempts INTEGER NOT NULL DEFAULT 0,
  max_retries INTEGER NOT NULL DEFAULT 3,
  payload JSONB,
  error TEXT,
  memory_mb DOUBLE PRECISION,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  started_at TIMESTAMPTZ,
  finished_at TIMESTAMPTZ
)
SQL);
        DB::statement('CREATE INDEX IF NOT EXISTS idx_worker_jobs_status ON worker_jobs (status, type)');

        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS job_errors (
  id BIGSERIAL PRIMARY KEY,
  job_id TEXT NOT NULL REFERENCES worker_jobs(id) ON DELETE CASCADE,
  attempt INTEGER,
  error TEXT,
  memory_mb DOUBLE PRECISION,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL);
        DB::statement('CREATE INDEX IF NOT EXISTS idx_job_errors_job ON job_errors (job_id)');
    }

    public function down(): void
    {
        foreach ([
            'job_errors', 'worker_jobs', 'eval_results', 'eval_runs', 'chat_messages', 'leads',
            'chunks', 'documents', 'news_items', 'contents', 'media',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('username');
            });
        }
    }
};
