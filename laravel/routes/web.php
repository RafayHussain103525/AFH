<?php

use App\Features\Admin\Controllers\AuthController;
use App\Features\Admin\Controllers\DashboardController;
use App\Features\Admin\Controllers\LeadsController;
use App\Features\Chat\Controllers\ChatController;
use App\Features\Evaluation\Controllers\Admin\EvaluationController;
use App\Features\Knowledge\Controllers\Admin\KnowledgeController;
use App\Features\Leads\Controllers\LeadController;
use App\Features\Media\Controllers\Admin\MediaController as AdminMediaController;
use App\Features\Media\Controllers\MediaController;
use App\Features\News\Controllers\Admin\NewsController;
use App\Features\Pages\Controllers\Admin\PageAdminController;
use App\Features\Pages\Controllers\DataScriptController;
use App\Features\Pages\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/* ---------------- public pages (same URLs the approved markup links to) ---------------- */
Route::get('/', [PageController::class, 'home']);
Route::get('/index.html', [PageController::class, 'home']);
Route::get('/about.html', [PageController::class, 'about']);
Route::get('/departments.html', [PageController::class, 'departments']);
Route::get('/doctors.html', [PageController::class, 'doctors']);
Route::get('/research.html', [PageController::class, 'research']);
Route::get('/achievements.html', [PageController::class, 'achievements']);
Route::get('/news.html', [PageController::class, 'news']);
Route::get('/blog.html', [PageController::class, 'blog']);
Route::get('/contact.html', [PageController::class, 'contact']);
Route::get('/appointments.html', [PageController::class, 'appointments']);

/* ---------------- data and media ---------------- */
Route::get('/js/site-data.js', [DataScriptController::class, 'show']);
Route::get('/media/{slug}/{file}', [MediaController::class, 'show'])
    ->where(['slug' => '[a-z0-9-]{1,64}', 'file' => '[a-z0-9]{1,6}\.webp']);

/* ---------------- chat + leads (proxied to the Python service) ---------------- */
Route::post('/api/chat', [ChatController::class, 'chat'])->middleware('throttle:chat');
Route::get('/api/health', [ChatController::class, 'health']);
Route::post('/api/lead', [LeadController::class, 'store'])->middleware('throttle:lead');

/* ---------------- admin ---------------- */
Route::get('/admin/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/admin/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index']);

    Route::get('/media', [AdminMediaController::class, 'index']);
    Route::post('/media', [AdminMediaController::class, 'store']);
    Route::patch('/media/{media}', [AdminMediaController::class, 'update']);
    Route::delete('/media/{media}', [AdminMediaController::class, 'destroy']);

    Route::redirect('/content', '/admin/pages');

    Route::get('/pages', [PageAdminController::class, 'index']);
    Route::get('/pages/{page}', [PageAdminController::class, 'edit']);
    Route::post('/pages/{page}/texts', [PageAdminController::class, 'updateTexts']);
    Route::get('/pages/{page}/items/{collection}/create', [PageAdminController::class, 'createItem']);
    Route::post('/pages/{page}/items/{collection}', [PageAdminController::class, 'storeItem']);
    Route::get('/pages/{page}/items/{collection}/{item}/edit', [PageAdminController::class, 'editItem']);
    Route::put('/pages/{page}/items/{collection}/{item}', [PageAdminController::class, 'updateItem']);
    Route::delete('/pages/{page}/items/{collection}/{item}', [PageAdminController::class, 'destroyItem']);

    Route::get('/news', [NewsController::class, 'index']);
    Route::get('/news/create', [NewsController::class, 'create']);
    Route::post('/news', [NewsController::class, 'store']);
    Route::get('/news/{news}/edit', [NewsController::class, 'edit']);
    Route::put('/news/{news}', [NewsController::class, 'update']);
    Route::delete('/news/{news}', [NewsController::class, 'destroy']);

    Route::get('/knowledge', [KnowledgeController::class, 'index']);
    Route::post('/knowledge/upload', [KnowledgeController::class, 'upload']);
    Route::post('/knowledge/reindex', [KnowledgeController::class, 'reindex']);
    Route::delete('/knowledge/{id}', [KnowledgeController::class, 'destroy']);

    Route::get('/leads', [LeadsController::class, 'index']);
    Route::get('/messages', [LeadsController::class, 'messages']);

    Route::get('/evaluation', [EvaluationController::class, 'index']);
    Route::post('/evaluation/run', [EvaluationController::class, 'run']);
});
