<?php

namespace App\Http\Controllers\Manage;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\CancelApprovalRequest;
use App\Http\Requests\Manage\ReturnReportRequest;
use App\Models\Department;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use App\Services\ApprovalService;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly ApprovalService $approval_service,
        private readonly ReportService $report_service,
    ) {
    }

    /**
     * APV-01 承認待ち一覧を表示する。
     */
    public function index(Request $request): \Inertia\Response
    {
        $conditions = [
            'status' => $request->query('status', ReportStatus::SUBMITTED->value),
            'weekly_period_id' => $request->query('weekly_period_id'),
            'department_id' => $request->query('department_id'),
            'user_name' => $request->query('user_name'),
        ];

        $reports = $this->approval_service->getListFor($request->user(), $conditions);

        return Inertia::render('Manage/Approval/Index', [
            'rows' => $reports->through(static fn (WeeklyReport $report): array => [
                'id' => $report->id,
                'user_name' => $report->user->name,
                'department_name' => $report->user->department?->name,
                'period_label' => $report->weeklyPeriod->label(),
                'status_label' => $report->status->label(),
                'submitted_at' => $report->submitted_at?->format('Y/m/d H:i'),
                'is_late' => $report->is_late,
            ]),
            'conditions' => $conditions,
            'status_options' => [
                ['value' => ReportStatus::SUBMITTED->value, 'label' => '承認待ち'],
                ['value' => ReportStatus::APPROVED->value, 'label' => '承認済み'],
                ['value' => 'all', 'label' => 'すべて'],
            ],
            'period_options' => WeeklyPeriod::query()
                ->latestFirst()
                ->get()
                ->map(static fn (WeeklyPeriod $period): array => [
                    'value' => (string) $period->id,
                    'label' => $period->label(),
                ])->all(),
            'department_options' => Department::query()
                ->orderBy('sort_order')
                ->get()
                ->map(static fn (Department $department): array => [
                    'value' => (string) $department->id,
                    'label' => $department->name,
                ])->all(),
        ]);
    }

    /**
     * APV-02 承認・差し戻し画面を表示する。
     */
    public function show(Request $request, WeeklyReport $report): \Inertia\Response
    {
        $this->authorize('view', $report);

        $weekly_report = $this->report_service->getDetail($report);

        return Inertia::render('Manage/Approval/Show', [
            'report' => [
                'id' => $weekly_report->id,
                'period_label' => $weekly_report->weeklyPeriod->label(),
                'user_name' => $weekly_report->user->name,
                'department_name' => $weekly_report->user->department?->name,
                'employee_number' => $weekly_report->user->employee_number,
                'status_label' => $weekly_report->status->label(),
                'is_late' => $weekly_report->is_late,
                'submitted_at' => $weekly_report->submitted_at?->format('Y/m/d H:i'),
                'approver_name' => $weekly_report->approver?->name,
                'approved_at' => $weekly_report->approved_at?->format('Y/m/d H:i'),
                'achievement' => $weekly_report->achievement,
                'plan' => $weekly_report->plan,
                'issue' => $weekly_report->issue,
            ],
            'histories' => $weekly_report->statusHistories
                ->sortBy([['created_at', 'asc'], ['id', 'asc']])
                ->map(static fn ($history): array => [
                    'id' => $history->id,
                    'operated_at' => $history->created_at->format('Y/m/d H:i'),
                    'operator_name' => $history->operator->name,
                    'action_label' => $history->action->label(),
                    'reason' => $history->reason,
                ])->values(),
            // 状態に応じてボタンを出し分ける（画面設計書 APV-02）
            'can_approve' => $request->user()->can('approve', $weekly_report),
            'can_cancel_approval' => $request->user()->can('cancelApproval', $weekly_report),
        ]);
    }

    /**
     * 承認する（FR-APV-04）。
     */
    public function approve(Request $request, WeeklyReport $report): RedirectResponse
    {
        $this->authorize('approve', $report);

        $this->approval_service->approve($report, $request->user());

        return redirect('/manage/approvals')->with('success', '週報を承認しました。');
    }

    /**
     * 差し戻す（FR-APV-05）。return は予約語のためメソッド名を returnReport とする。
     */
    public function returnReport(ReturnReportRequest $request, WeeklyReport $report): RedirectResponse
    {
        $this->authorize('returnReport', $report);

        $this->approval_service->returnReport($report, $request->user(), $request->validated('reason'));

        return redirect('/manage/approvals')->with('success', '週報を差し戻しました。');
    }

    /**
     * 承認を取り消す（FR-APV-06）。
     */
    public function cancelApproval(CancelApprovalRequest $request, WeeklyReport $report): RedirectResponse
    {
        $this->authorize('cancelApproval', $report);

        $this->approval_service->cancelApproval($report, $request->user(), $request->validated('reason'));

        return redirect('/manage/approvals')->with('success', '承認を取り消しました。');
    }
}
