<?php

namespace App\Policies;

use App\Enums\ReportStatus;
use App\Models\User;
use App\Models\WeeklyReport;

class WeeklyReportPolicy
{
    /**
     * 閲覧できるか（BR-14 / BR-15）。
     */
    public function view(User $user, WeeklyReport $weekly_report): bool
    {
        if ($user->isAdmin() === true) {
            return true;
        }

        return $weekly_report->user_id === $user->id;
    }

    /**
     * 編集できるか（BR-08 / BR-09）。
     */
    public function update(User $user, WeeklyReport $weekly_report): bool
    {
        return $weekly_report->user_id === $user->id
            && $weekly_report->isEditable() === true;
    }

    /**
     * 提出できるか。
     */
    public function submit(User $user, WeeklyReport $weekly_report): bool
    {
        return $this->update($user, $weekly_report);
    }

    /**
     * 承認できるか（BR-10 / FR-APV-10）。
     */
    public function approve(User $user, WeeklyReport $weekly_report): bool
    {
        return $weekly_report->status === ReportStatus::SUBMITTED
            && $user->canApproveFor($weekly_report->user);
    }

    /**
     * 差し戻せるか（BR-10）。
     */
    public function returnReport(User $user, WeeklyReport $weekly_report): bool
    {
        return $this->approve($user, $weekly_report);
    }

    /**
     * 承認を取り消せるか（BR-10 / WR-4）。
     */
    public function cancelApproval(User $user, WeeklyReport $weekly_report): bool
    {
        return $weekly_report->status === ReportStatus::APPROVED
            && $user->canApproveFor($weekly_report->user);
    }
}
