<?php

use App\Http\Controllers\Manage\ApprovalController;
use App\Http\Controllers\Manage\ReminderSettingController;
use App\Http\Controllers\Manage\SubmissionStatusController;
use App\Http\Controllers\Manage\UserController;
use App\Http\Controllers\Manage\UserPasswordController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 管理画面ルート
|--------------------------------------------------------------------------
|
| bootstrap/app.php から読み込まれる。プレフィックス /manage、
| ミドルウェア web / auth / admin が適用済みのため、ここでは指定しない。
| 定義するルートは詳細設計書 3.2 を参照。
|
*/

// APV-01 承認待ち一覧 / APV-02 承認・差し戻し
Route::get('/approvals', [ApprovalController::class, 'index']);
Route::get('/approvals/{report}', [ApprovalController::class, 'show']);
Route::post('/approvals/{report}/approve', [ApprovalController::class, 'approve']);
Route::post('/approvals/{report}/return', [ApprovalController::class, 'returnReport']);
Route::post('/approvals/{report}/cancel', [ApprovalController::class, 'cancelApproval']);

// USR-01 利用者一覧 / USR-02 利用者登録・編集
// /users/create は /users/{user} より先に定義する
Route::get('/users', [UserController::class, 'index']);
Route::get('/users/create', [UserController::class, 'create']);
Route::post('/users', [UserController::class, 'store']);
Route::get('/users/{user}/edit', [UserController::class, 'edit']);
Route::put('/users/{user}', [UserController::class, 'update']);
Route::put('/users/{user}/password', [UserPasswordController::class, 'update']);

// RMD-01 提出状況マトリクス
Route::get('/submission-status', [SubmissionStatusController::class, 'index']);

// RMD-02 リマインド設定
Route::get('/reminder-settings', [ReminderSettingController::class, 'edit']);
Route::put('/reminder-settings', [ReminderSettingController::class, 'update']);
