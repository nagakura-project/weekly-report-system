<?php

namespace App\Services;

use App\Enums\ReminderResult;
use App\Enums\ReportStatus;
use App\Jobs\SendReminderMailJob;
use App\Models\ReminderLog;
use App\Models\ReminderSetting;
use App\Models\User;
use App\Models\WeeklyPeriod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReminderService
{
    /**
     * 設定は1レコードのみを扱う（RM-3）。
     */
    public function getSetting(): ReminderSetting
    {
        return ReminderSetting::current();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateSetting(array $input): void
    {
        $setting = $this->getSetting();

        $setting->update([
            'is_enabled' => $input['is_enabled'],
            'send_time' => $input['send_time'],
        ]);
    }

    /**
     * 設定が有効で、かつ現在時刻が送信時刻と一致するか（FR-RMD-01 / FR-RMD-08）。
     *
     * 送信時刻を画面から変更できるため、スケジューラでは固定時刻を指定できない。
     * コマンドを毎分実行し、ここで突き合わせる（詳細設計書 8.2）。
     */
    public function shouldSendNow(CarbonInterface $now): bool
    {
        $setting = $this->getSetting();

        if ($setting->is_enabled !== true) {
            return false;
        }

        return $now->format('H:i') === substr((string) $setting->send_time, 0, 5);
    }

    /**
     * 提出期限を過ぎた週次期間のうち、最も新しいものを対象とする。
     */
    public function findTargetPeriod(CarbonInterface $now): ?WeeklyPeriod
    {
        return WeeklyPeriod::query()
            ->where('submission_deadline', '<', $now)
            ->orderByDesc('submission_deadline')
            ->first();
    }

    /**
     * 未提出者を取得する（FR-RMD-02 / FR-RMD-05）。
     *
     * 週報が存在しない利用者、または状態が下書きの利用者を未提出として扱う。
     * 状態が「停止」の利用者は対象から除外する。
     */
    public function findUnsubmittedUsers(WeeklyPeriod $weekly_period): Collection
    {
        return User::query()
            ->active()
            ->where(function (Builder $query) use ($weekly_period): void {
                $query->whereDoesntHave('weeklyReports', static function (Builder $report_query) use ($weekly_period): void {
                    $report_query->where('weekly_period_id', $weekly_period->id);
                })->orWhereHas('weeklyReports', static function (Builder $report_query) use ($weekly_period): void {
                    $report_query->where('weekly_period_id', $weekly_period->id)
                        ->where('status', ReportStatus::DRAFT);
                });
            })
            ->orderBy('employee_number')
            ->get();
    }

    /**
     * 未提出者ごとに送信ログを作成し、メール送信をキューに投入する（FR-RMD-03 / FR-RMD-06）。
     *
     * 重複送信は reminder_logs の一意制約で防ぐ（FR-RMD-04 / BR-22）。
     * 既にログがある利用者は投入しない。
     *
     * @return int 投入件数
     */
    public function dispatchReminders(WeeklyPeriod $weekly_period): int
    {
        $already_sent_user_ids = ReminderLog::query()
            ->where('weekly_period_id', $weekly_period->id)
            ->pluck('user_id')
            ->all();

        $target_users = $this->findUnsubmittedUsers($weekly_period)
            ->reject(static fn (User $user): bool => in_array($user->id, $already_sent_user_ids, true));

        $dispatched_count = 0;

        foreach ($target_users as $user) {
            DB::transaction(function () use ($user, $weekly_period): void {
                $log = ReminderLog::query()->create([
                    'user_id' => $user->id,
                    'weekly_period_id' => $weekly_period->id,
                ]);

                SendReminderMailJob::dispatch($log->id);
            });

            $dispatched_count++;
        }

        return $dispatched_count;
    }

    /**
     * 送信結果を記録する（FR-RMD-07）。
     */
    public function recordResult(ReminderLog $reminder_log, ReminderResult $result, ?string $error_message = null): void
    {
        $reminder_log->update([
            'sent_at' => now(),
            'result' => $result,
            'error_message' => $error_message,
        ]);
    }
}
