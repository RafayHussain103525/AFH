<?php

namespace App\Features\Admin\Controllers;

use App\Features\Media\Models\Media;
use App\Features\News\Models\NewsItem;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $avg = DB::table('chat_messages')->whereNotNull('judge_score')->avg('judge_score');
        $recent = DB::table('chat_messages')->where('role', 'user')->orderByDesc('id')->limit(8)->get();

        return view('admin.dashboard', [
            'stats' => [
                'media' => Media::count(),
                'news' => NewsItem::count(),
                'documents' => DB::table('documents')->count(),
                'chunks' => DB::table('chunks')->count(),
                'leads' => DB::table('leads')->count(),
                'messages' => DB::table('chat_messages')->count(),
                'avg_judge' => $avg ? round((float) $avg, 1) : null,
            ],
            'recent' => $recent,
        ]);
    }
}
