<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendRemindersCommand extends Command
{
    protected $signature = 'reminder:send {--force : 送信時刻の判定を行わず即座に実行する}';

    protected $description = '未提出者へリマインドメールを送信する';

    public function handle(ReminderService $reminder_service): int
    {
        $now = Carbon::now();

        // 送信時刻を画面から変更できるため、毎分実行して時刻を突き合わせる（詳細設計書 8.2）
        if ($this->option('force') !== true && $reminder_service->shouldSendNow($now) !== true) {
            return self::SUCCESS;
        }

        $weekly_period = $reminder_service->findTargetPeriod($now);

        if ($weekly_period === null) {
            $this->info('提出期限を過ぎた週次期間がありません。');

            return self::SUCCESS;
        }

        $dispatched_count = $reminder_service->dispatchReminders($weekly_period);

        $this->info(sprintf(
            '対象週 %s 〜 %s のリマインドを %d 件キューに投入しました。',
            $weekly_period->start_date->format('Y/m/d'),
            $weekly_period->end_date->format('Y/m/d'),
            $dispatched_count
        ));

        return self::SUCCESS;
    }
}
