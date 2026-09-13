<?php

namespace App\Jobs;

use App\Enums\ReminderResult;
use App\Mail\ReminderMail;
use App\Models\ReminderLog;
use App\Services\ReminderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendReminderMailJob implements ShouldQueue
{
    use Queueable;

    /**
     * リトライ回数と間隔（詳細設計書 8.3）。
     */
    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        private readonly int $reminder_log_id,
    ) {
    }

    public function handle(ReminderService $reminder_service): void
    {
        $reminder_log = ReminderLog::query()->with(['user', 'weeklyPeriod'])->find($this->reminder_log_id);

        if ($reminder_log === null) {
            Log::warning('リマインド送信ログが見つかりません。', ['reminder_log_id' => $this->reminder_log_id]);

            return;
        }

        Mail::to($reminder_log->user->email)
            ->send(new ReminderMail($reminder_log->user, $reminder_log->weeklyPeriod));

        $reminder_service->recordResult($reminder_log, ReminderResult::SUCCESS);
    }

    /**
     * 送信に失敗しても週報の提出・承認業務には影響させない（非機能要件 9.3）。
     */
    public function failed(Throwable $exception): void
    {
        $reminder_log = ReminderLog::query()->find($this->reminder_log_id);

        if ($reminder_log === null) {
            return;
        }

        app(ReminderService::class)->recordResult(
            $reminder_log,
            ReminderResult::FAILED,
            mb_substr($exception->getMessage(), 0, 1000)
        );
    }
}
