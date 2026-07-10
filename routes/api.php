<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageAuditController;
use App\Http\Controllers\AuditCallbackController;

/*
|--------------------------------------------------------------------------
| API Routes — 图片内容审核 API
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // 图片审核 API
    Route::prefix('audit')->name('api.audit.')->group(function () {
        Route::post('/submit',     [ImageAuditController::class, 'submitAudit']);
        Route::post('/submit-url', [ImageAuditController::class, 'submitUrlAudit']);
        Route::get('/result/{taskId}', [ImageAuditController::class, 'queryResult']);
        Route::get('/history',     [ImageAuditController::class, 'history']);
        Route::get('/stats',       [ImageAuditController::class, 'stats']);
        Route::delete('/{id}',     [ImageAuditController::class, 'destroy']);
    });
});

// 阿里云回调
Route::post('/audit/callback', [AuditCallbackController::class, 'handle'])
    ->name('api.audit.callback');
