<?php

namespace App\Services;

use App\Enums\HistoryAction;
use App\Enums\ReportStatus;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Models\WeeklyReport;
use Illuminate\Support\Collection;

class ReportHistoryService
{
    /**
     * 状態遷移履歴を1件登録する（BR-13）。
     */
    public function record(
        WeeklyReport $weekly_report,
        User $operator,
        HistoryAction $action,
        ReportStatus $from_status,
        ReportStatus $to_status,
        ?string $reason = null,
    ): void {
        ReportStatusHistory::query()->create([
            'weekly_report_id' => $weekly_report->id,
            'operated_by' => $operator->id,
            'action' => $action,
            'from_status' => $from_status,
            'to_status' => $to_status,
            'reason' => $reason,
        ]);
    }

    /**
     * 履歴を古い順に取得する（FR-RPT-10）。
     */
    public function getTimeline(WeeklyReport $weekly_report): Collection
    {
        return $weekly_report->statusHistories()
            ->with('operator')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }
}
