<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageAuditController;
use App\Http\Controllers\AuditCallbackController;

/*
|--------------------------------------------------------------------------
| Web Routes — 图片内容审核系统
|--------------------------------------------------------------------------
*/

// 首页重定向
Route::get('/', fn() => redirect()->route('image-audit.index'));

// 需要认证的路由组
Route::middleware(['auth', 'web'])->group(function () {

    // ===== 图片审核 =====
    Route::prefix('audit')->name('image-audit.')->group(function () {

        // 页面路由
        Route::get('/',              [ImageAuditController::class, 'index'])->name('index');
        Route::get('/history',       [ImageAuditController::class, 'history'])->name('history');
        Route::get('/stats',         [ImageAuditController::class, 'stats'])->name('stats');
        Route::get('/{id}',          [ImageAuditController::class, 'show'])->name('show');

        // 操作路由
        Route::post('/submit',       [ImageAuditController::class, 'submitAudit'])->name('submit');
        Route::post('/submit-url',   [ImageAuditController::class, 'submitUrlAudit'])->name('submit-url');
        Route::get('/query/{taskId}',[ImageAuditController::class, 'queryResult'])->name('query');
        Route::post('/reaudit/{imageId}', [ImageAuditController::class, 'reaudit'])->name('reaudit');
        Route::delete('/{id}',       [ImageAuditController::class, 'destroy'])->name('destroy');
        Route::post('/batch-destroy',[ImageAuditController::class, 'batchDestroy'])->name('batch-destroy');
    });
});

// 阿里云回调路由（无需认证，但需签名验证）
Route::post('/api/audit/callback', [AuditCallbackController::class, 'handle'])
    ->name('audit.callback')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// 认证路由（Laravel Breeze / Jetstream 自动生成）
require __DIR__ . '/auth.php';
