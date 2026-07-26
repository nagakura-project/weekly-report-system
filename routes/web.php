<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| 公開ルーティング
|--------------------------------------------------------------------------
| 管理画面のルーティングは routes/manage.php に定義する（CLAUDE.md 参照）。
| 現時点では Laravel + Inertia + Vue の疎通確認用ルートのみを持つ。
*/

Route::get('/', function (): \Inertia\Response {
    return Inertia::render('Welcome', [
        'laravelVersion' => app()->version(),
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');
