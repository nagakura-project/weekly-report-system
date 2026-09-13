<?php

namespace App\Services;

use App\Enums\HistoryAction;
use App\Enums\ReportStatus;
use App\Models\User;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(
        private readonly ReportHistoryService $report_history_service,
    ) {
    }

    /**
     * 週報が未作成の週も「未提出」として並べるため、週次期間を軸に取得する
     * （画面設計書 RPT-01）。
     *
     * @param  array<string, mixed>  $conditions
     */
    public function getListForUser(User $user, array $conditions): LengthAwarePaginator
    {
        $month = $conditions['month'] ?? null;
        $status = $conditions['status'] ?? null;

        return WeeklyPeriod::query()
            ->with(['weeklyReports' => static fn ($query) => $query->where('user_id', $user->id)])
            ->when($month !== null && $month !== '', static function (Builder $query) use ($month): void {
                [$year, $month_number] = explode('-', $month);
                $query->whereYear('start_date', (int) $year)
                    ->whereMonth('start_date', (int) $month_number);
            })
            ->when($status === 'not_created', static function (Builder $query) use ($user): void {
                $query->whereDoesntHave('weeklyReports', static fn ($report_query) => $report_query->where('user_id', $user->id));
            })
            ->when(
                $status !== null && $status !== '' && $status !== 'not_created',
                static function (Builder $query) use ($user, $status): void {
                    $query->whereHas('weeklyReports', static fn ($report_query) => $report_query
                        ->where('user_id', $user->id)
                        ->where('status', $status));
                }
            )
            ->latestFirst()
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * 週報が未作成の週次期間を取得する（RPT-02 の対象週プルダウン用）。
     */
    public function getSelectablePeriods(User $user): Collection
    {
        return WeeklyPeriod::query()
            ->whereDoesntHave('weeklyReports', static fn ($query) => $query->where('user_id', $user->id))
            ->latestFirst()
            ->get();
    }

    /**
     * 下書きとして保存する。既存があれば内容を更新する（FR-RPT-06 / BR-05）。
     *
     * @param  array<string, mixed>  $input
     */
    public function saveDraft(User $user, array $input): WeeklyReport
    {
        $weekly_report = WeeklyReport::query()->firstOrNew([
            'user_id' => $user->id,
            'weekly_period_id' => $input['weekly_period_id'],
        ]);

        $weekly_report->fill([
            'achievement' => $input['achievement'] ?? null,
            'plan' => $input['plan'] ?? null,
            'issue' => $input['issue'] ?? null,
        ]);

        // 新規作成時のみ状態を設定する。差し戻し中の週報を下書きに戻さないため、
        // 既存レコードの status には手を触れない。
        if ($weekly_report->exists !== true) {
            $weekly_report->status = ReportStatus::DRAFT;
        }

        $weekly_report->save();

        return $weekly_report;
    }

    /**
     * 提出する（FR-RPT-07 / BR-04）。
     */
    public function submit(WeeklyReport $weekly_report, User $operator): void
    {
        DB::transaction(function () use ($weekly_report, $operator): void {
            $from_status = $weekly_report->status;
            $submitted_at = now();

            $weekly_report->update([
                'status' => ReportStatus::SUBMITTED,
                'submitted_at' => $submitted_at,
                'is_late' => $weekly_report->weeklyPeriod->isDeadlinePassed($submitted_at),
            ]);

            $this->report_history_service->record(
                $weekly_report,
                $operator,
                HistoryAction::SUBMIT,
                $from_status,
                ReportStatus::SUBMITTED
            );
        });
    }

    /**
     * 週報と履歴を取得する（FR-RPT-10）。
     */
    public function getDetail(WeeklyReport $weekly_report): WeeklyReport
    {
        return $weekly_report->load([
            'user.department',
            'weeklyPeriod',
            'approver',
            'statusHistories.operator',
        ]);
    }
}
