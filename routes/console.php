<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| スケジュール定義（詳細設計書 8.4）
|--------------------------------------------------------------------------
|
| 稼働には以下が必要。
|   開発: php artisan schedule:work
|   本番: タスクスケジューラから php artisan schedule:run を毎分実行
|   キュー: php artisan queue:work を常時稼働
|
*/

// 当週の週次期間を生成する（毎週月曜 0:05）
Schedule::command('weekly-period:generate')->weeklyOn(1, '00:05');

// リマインドの送信。送信時刻は画面から変更できるため、毎分実行して
// コマンド内で設定値と突き合わせる。
Schedule::command('reminder:send')->everyMinute()->withoutOverlapping();
