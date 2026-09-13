<?php

namespace App\Services;

use App\Models\User;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class SubmissionStatusService
{
    /**
     * 行を利用者、列を週次期間としたマトリクスを組み立てる（FR-RMD-09〜13）。
     *
     * @return array{periods: array<int, array<string, mixed>>, rows: array<int, array<string, mixed>>}
     */
    public function getMatrix(int $week_count, ?int $department_id = null): array
    {
        $periods = WeeklyPeriod::query()
            ->latestFirst()
            ->limit($week_count)
            ->get();

        $users = User::query()
            ->active()
            ->with('department')
            ->when($department_id !== null && $department_id !== '', static function (Builder $query) use ($department_id): void {
                $query->where('department_id', $department_id);
            })
            ->orderBy('employee_number')
            ->get();

        $reports = WeeklyReport::query()
            ->whereIn('weekly_period_id', $periods->pluck('id'))
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->keyBy(static fn (WeeklyReport $report): string => $report->user_id . '-' . $report->weekly_period_id);

        $now = Carbon::now();

        return [
            'periods' => $periods->map(static fn (WeeklyPeriod $period): array => [
                'id' => $period->id,
                'label' => $period->start_date->format('m/d'),
                'full_label' => $period->label(),
                'deadline' => $period->submission_deadline->format('Y/m/d H:i'),
            ])->all(),
            'rows' => $users->map(function (User $user) use ($periods, $reports, $now): array {
                return [
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'department_name' => $user->department?->name,
                    'cells' => $periods->map(function (WeeklyPeriod $period) use ($user, $reports, $now): array {
                        return $this->toCell($reports->get($user->id . '-' . $period->id), $period, $now);
                    })->all(),
                ];
            })->all(),
        ];
    }

    /**
     * セルの表示内容を決める（画面設計書 RMD-01）。
     *
     * 週報がない場合、提出期限を過ぎていれば「未提出」、期限前なら「―」とする。
     *
     * @return array<string, mixed>
     */
    private function toCell(?WeeklyReport $weekly_report, WeeklyPeriod $weekly_period, Carbon $now): array
    {
        if ($weekly_report === null) {
            $is_deadline_passed = $weekly_period->isDeadlinePassed($now);

            return [
                'report_id' => null,
                'state' => $is_deadline_passed === true ? 'not_submitted' : 'before_deadline',
                'label' => $is_deadline_passed === true ? '未提出' : '期限前',
                'mark' => $is_deadline_passed === true ? '✕' : '―',
                'is_late' => false,
            ];
        }

        return [
            'report_id' => $weekly_report->id,
            'state' => $weekly_report->status->value,
            'label' => $weekly_report->status->label(),
            'mark' => $this->markOf($weekly_report->status->value),
            'is_late' => $weekly_report->is_late,
        ];
    }

    private function markOf(string $status): string
    {
        return match ($status) {
            'approved' => '✔',
            'submitted' => '▲',
            'draft' => '△',
            'returned' => '↩',
            default => '―',
        };
    }
}
