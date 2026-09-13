<?php

namespace App\Services;

use App\Enums\HistoryAction;
use App\Enums\ReportStatus;
use App\Models\User;
use App\Models\WeeklyReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ApprovalService
{
    public function __construct(
        private readonly ReportHistoryService $report_history_service,
    ) {
    }

    /**
     * 自分が承認できる週報を取得する（FR-APV-01〜03）。
     *
     * 既定は承認待ち（提出済み）のみ。承認取り消し（WR-4）を行うために、
     * 承認済みも絞り込みで表示できるようにしている。
     *
     * @param  array<string, mixed>  $conditions
     */
    public function getListFor(User $approver, array $conditions): LengthAwarePaginator
    {
        $status = $conditions['status'] ?? ReportStatus::SUBMITTED->value;
        $weekly_period_id = $conditions['weekly_period_id'] ?? null;
        $department_id = $conditions['department_id'] ?? null;
        $user_name = $conditions['user_name'] ?? null;

        return WeeklyReport::query()
            ->approvableBy($approver)
            ->with(['user.department', 'weeklyPeriod'])
            ->when($status === 'all', static function (Builder $query): void {
                $query->whereIn('status', [ReportStatus::SUBMITTED, ReportStatus::APPROVED]);
            })
            ->when($status !== 'all', static function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($weekly_period_id !== null && $weekly_period_id !== '', static function (Builder $query) use ($weekly_period_id): void {
                $query->where('weekly_period_id', $weekly_period_id);
            })
            ->when($department_id !== null && $department_id !== '', static function (Builder $query) use ($department_id): void {
                $query->whereHas('user', static fn (Builder $user_query) => $user_query->where('department_id', $department_id));
            })
            ->when($user_name !== null && $user_name !== '', static function (Builder $query) use ($user_name): void {
                $query->whereHas('user', static fn (Builder $user_query) => $user_query->where('name', 'like', '%' . $user_name . '%'));
            })
            ->orderBy('submitted_at')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * 承認する（FR-APV-04）。
     */
    public function approve(WeeklyReport $weekly_report, User $approver): void
    {
        DB::transaction(function () use ($weekly_report, $approver): void {
            $from_status = $weekly_report->status;

            $weekly_report->update([
                'status' => ReportStatus::APPROVED,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $this->report_history_service->record(
                $weekly_report,
                $approver,
                HistoryAction::APPROVE,
                $from_status,
                ReportStatus::APPROVED
            );
        });
    }

    /**
     * 差し戻す（FR-APV-05 / BR-11）。
     */
    public function returnReport(WeeklyReport $weekly_report, User $approver, string $reason): void
    {
        DB::transaction(function () use ($weekly_report, $approver, $reason): void {
            $from_status = $weekly_report->status;

            $weekly_report->update([
                'status' => ReportStatus::RETURNED,
            ]);

            $this->report_history_service->record(
                $weekly_report,
                $approver,
                HistoryAction::RETURN_REPORT,
                $from_status,
                ReportStatus::RETURNED,
                $reason
            );
        });
    }

    /**
     * 承認を取り消し、提出済みに戻す（FR-APV-06 / FR-APV-07 / BR-12）。
     */
    public function cancelApproval(WeeklyReport $weekly_report, User $approver, string $reason): void
    {
        DB::transaction(function () use ($weekly_report, $approver, $reason): void {
            $from_status = $weekly_report->status;

            $weekly_report->update([
                'status' => ReportStatus::SUBMITTED,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            $this->report_history_service->record(
                $weekly_report,
                $approver,
                HistoryAction::CANCEL_APPROVAL,
                $from_status,
                ReportStatus::SUBMITTED,
                $reason
            );
        });
    }
}
