<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\User;
use App\Models\WeeklyReport;

class MenuService
{
    public function __construct(
        private readonly WeeklyPeriodService $weekly_period_service,
    ) {
    }

    /**
     * メニュー画面に表示する情報を組み立てる（FR-MENU-01〜05）。
     *
     * @return array<string, mixed>
     */
    public function getDashboardForUser(User $user): array
    {
        $current_period = $this->weekly_period_service->getCurrent();

        $current_report = $current_period === null ? null : WeeklyReport::query()
            ->ownedBy($user)
            ->where('weekly_period_id', $current_period->id)
            ->first();

        $is_overdue = $current_period !== null
            && $current_period->isDeadlinePassed()
            && ($current_report === null || $current_report->status->isUnsubmitted());

        return [
            'current_period' => $current_period === null ? null : [
                'id' => $current_period->id,
                'label' => $current_period->label(),
                'deadline' => $current_period->submission_deadline->format('Y/m/d H:i'),
            ],
            'current_report' => $current_report === null ? null : [
                'id' => $current_report->id,
                'status' => $current_report->status->value,
                'status_label' => $current_report->status->label(),
                'is_editable' => $current_report->isEditable(),
            ],
            'is_overdue' => $is_overdue,
            'returned_count' => WeeklyReport::query()
                ->ownedBy($user)
                ->where('status', ReportStatus::RETURNED)
                ->count(),
            'waiting_approval_count' => $user->isAdmin() !== true ? 0 : WeeklyReport::query()
                ->approvableBy($user)
                ->waitingApproval()
                ->count(),
        ];
    }
}
