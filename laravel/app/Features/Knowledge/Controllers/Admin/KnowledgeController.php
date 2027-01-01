<?php

namespace App\Features\Knowledge\Controllers\Admin;

use App\Features\Ai\Services\AiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Knowledge base admin: uploads the latest PDF for the Python RAG service,
 * which chunks and embeds it asynchronously.
 */
class KnowledgeController extends Controller
{
    public function index(): View
    {
        return view('admin.knowledge', [
            'documents' => DB::table('documents')->orderByDesc('created_at')->get(),
            'ai' => AiClient::health()['status'],
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'document' => ['required', 'file', 'max:'.config('afh.pdf.max_kb')],
            'label' => ['nullable', 'string', 'max:200'],
        ], ['document.max' => 'PDF is too large (max '.round(config('afh.pdf.max_kb') / 1024).' MB).']);

        $file = $request->file('document');
        $ext = strtolower($file->getClientOriginalExtension());
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 8);
        $mime = (string) $file->getMimeType();
        if ($ext !== 'pdf' || ! str_starts_with($head, '%PDF-') || ! in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            return back()->withErrors(['document' => 'Only real PDF files are accepted.']);
        }

        $id = (string) Str::uuid();
        $dir = rtrim((string) config('afh.pdf.storage'), '/');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/'.$id.'.pdf';
        // UploadedFile::move() handles cross-filesystem moves (/tmp and /data are
        // different mounts in Docker). The old `File::move() || copy()` raised a
        // warning->ErrorException on EXDEV and then re-read an already-moved file.
        $file->move($dir, $id.'.pdf');

        $label = trim(preg_replace('/[\x00-\x1F\x7F]/', '', (string) ($request->input('label') ?: $file->getClientOriginalName()))) ?: 'document.pdf';
        $label = mb_substr($label, 0, 200);

        DB::table('documents')->updateOrInsert(['id' => $id], [
            'filename' => $label,
            'stored_path' => $path,
            'status' => 'queued',
            'error' => null,
            'page_count' => null,
            'chunk_count' => 0,
            'uploaded_by' => auth()->user()->username ?? 'admin',
            'created_at' => now(),
        ]);

        try {
            $res = AiClient::post('/ingest', [
                'path' => $path,
                'doc_id' => $id,
                'label' => $label,
                'uploaded_by' => auth()->user()->username ?? 'admin',
                'stored_path' => $path,
            ], 15);
            if (! $res->successful()) {
                DB::table('documents')->where('id', $id)->update(['status' => 'failed', 'error' => 'AI service rejected the document ('.$res->status().')']);

                return back()->withErrors(['document' => 'The AI service could not accept the document.']);
            }
        } catch (\Throwable $e) {
            DB::table('documents')->where('id', $id)->update(['status' => 'failed', 'error' => 'AI service unreachable']);

            return back()->withErrors(['document' => 'The AI service is unreachable right now. The file was saved and can be re-sent later.']);
        }

        return redirect('/admin/knowledge')->with('ok', "“{$label}” uploaded. Chunking and embedding run in the background — refresh to see the chunk count.");
    }

    public function reindex(): RedirectResponse
    {
        try {
            AiClient::post('/ingest/default', [], 10);
        } catch (\Throwable $e) {
            return back()->withErrors(['document' => 'The AI service is unreachable right now.']);
        }

        return redirect('/admin/knowledge')->with('ok', 'Re-index of the bundled dossier queued.');
    }

    public function destroy(string $id): RedirectResponse
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)) {
            abort(404);
        }
        $doc = DB::table('documents')->where('id', $id)->first();
        if ($doc) {
            DB::table('chunks')->where('document_id', $id)->delete();
            DB::table('documents')->where('id', $id)->delete();
            $path = rtrim((string) config('afh.pdf.storage'), '/').'/'.$id.'.pdf';
            if (is_file($path)) {
                @unlink($path);
            }
        }

        return redirect('/admin/knowledge')->with('ok', 'Document removed from the knowledge base.');
    }
}
