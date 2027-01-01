<?php

namespace App\Features\Admin\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeadsController extends Controller
{
    public function index(): View
    {
        return view('admin.leads', ['leads' => DB::table('leads')->orderByDesc('created_at')->limit(300)->get()]);
    }

    public function messages(): View
    {
        return view('admin.messages', ['messages' => DB::table('chat_messages')->orderByDesc('id')->limit(200)->get()]);
    }
}
