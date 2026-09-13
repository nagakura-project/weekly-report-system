<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportSubmissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 公開ルーティング
|--------------------------------------------------------------------------
| 管理画面のルーティングは routes/manage.php に定義する（CLAUDE.md 参照）。
| 定義するルートは詳細設計書 3.1 を参照。
*/

Route::middleware('guest')->group(function (): void {
    // AUTH-01 ログイン
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy']);

    // MENU-01 メニュー
    Route::get('/', [MenuController::class, 'index']);

    // AUTH-02 パスワード変更
    Route::get('/password/edit', [PasswordController::class, 'edit']);
    Route::put('/password', [PasswordController::class, 'update']);

    // RPT-01〜03 週報報告
    // /reports/create は /reports/{report} より先に定義する
    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/reports/create', [ReportController::class, 'create']);
    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/reports/{report}', [ReportController::class, 'show']);
    Route::get('/reports/{report}/edit', [ReportController::class, 'edit']);
    Route::put('/reports/{report}', [ReportController::class, 'update']);
    Route::post('/reports/{report}/submit', [ReportSubmissionController::class, 'store']);

    // CSV-01 CSV出力
    Route::get('/exports', [ExportController::class, 'index']);
    Route::post('/exports', [ExportController::class, 'store']);
});
