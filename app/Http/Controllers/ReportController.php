<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Requests\Report\SaveReportRequest;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $report_service,
    ) {
    }

    /**
     * RPT-01 週報一覧を表示する。
     */
    public function index(Request $request): \Inertia\Response
    {
        $conditions = [
            'month' => $request->query('month'),
            'status' => $request->query('status'),
        ];

        $periods = $this->report_service->getListForUser($request->user(), $conditions);

        return Inertia::render('Report/Index', [
            'rows' => $periods->through(fn (WeeklyPeriod $period): array => $this->toRow($period)),
            'conditions' => $conditions,
            'status_options' => array_merge(
                [['value' => 'not_created', 'label' => '未提出']],
                ReportStatus::options()
            ),
            'month_options' => $this->monthOptions(),
        ]);
    }

    /**
     * RPT-02 週報作成画面を表示する。
     */
    public function create(Request $request): \Inertia\Response
    {
        $periods = $this->report_service->getSelectablePeriods($request->user());
        $requested_period_id = (int) $request->query('weekly_period_id');

        return Inertia::render('Report/Edit', [
            'report' => null,
            'selectable_periods' => $periods->map(static fn (WeeklyPeriod $period): array => [
                'id' => $period->id,
                'label' => $period->label(),
            ])->values(),
            'selected_period_id' => $requested_period_id > 0 ? $requested_period_id : $periods->first()?->id,
            'return_reason' => null,
            'is_deadline_passed' => false,
        ]);
    }

    /**
     * 週報を保存する。提出が指定された場合は続けて提出する。
     */
    public function store(SaveReportRequest $request): RedirectResponse
    {
        $weekly_report = $this->report_service->saveDraft($request->user(), $request->validated());

        if ($request->validated('action') === 'submit') {
            $this->authorize('submit', $weekly_report);
            $this->report_service->submit($weekly_report, $request->user());

            return redirect('/reports')->with('success', $this->submittedMessage($weekly_report->fresh()));
        }

        return redirect('/reports')->with('success', '下書きを保存しました。');
    }

    /**
     * RPT-03 週報詳細を表示する。
     */
    public function show(Request $request, WeeklyReport $report): \Inertia\Response
    {
        $this->authorize('view', $report);

        $weekly_report = $this->report_service->getDetail($report);

        return Inertia::render('Report/Show', [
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
            'can_edit' => $request->user()->can('update', $weekly_report),
        ]);
    }

    /**
     * RPT-02 週報編集画面を表示する。
     */
    public function edit(WeeklyReport $report): \Inertia\Response
    {
        $this->authorize('update', $report);

        $report->load(['weeklyPeriod', 'statusHistories']);

        return Inertia::render('Report/Edit', [
            'report' => [
                'id' => $report->id,
                'weekly_period_id' => $report->weekly_period_id,
                'period_label' => $report->weeklyPeriod->label(),
                'achievement' => $report->achievement,
                'plan' => $report->plan,
                'issue' => $report->issue,
                'status_label' => $report->status->label(),
            ],
            'selectable_periods' => [],
            'selected_period_id' => $report->weekly_period_id,
            'return_reason' => $report->latestReturnReason(),
            'is_deadline_passed' => $report->weeklyPeriod->isDeadlinePassed(),
        ]);
    }

    /**
     * 週報を更新する。提出が指定された場合は続けて提出する。
     */
    public function update(SaveReportRequest $request, WeeklyReport $report): RedirectResponse
    {
        $this->authorize('update', $report);

        $weekly_report = $this->report_service->saveDraft($request->user(), $request->validated());

        if ($request->validated('action') === 'submit') {
            $this->report_service->submit($weekly_report, $request->user());

            return redirect('/reports')->with('success', $this->submittedMessage($weekly_report->fresh()));
        }

        return redirect('/reports')->with('success', '下書きを保存しました。');
    }

    /**
     * 一覧の1行を組み立てる。週報が未作成の週は「未提出」として扱う。
     *
     * @return array<string, mixed>
     */
    private function toRow(WeeklyPeriod $period): array
    {
        $report = $period->weeklyReports->first();

        if ($report === null) {
            return [
                'period_id' => $period->id,
                'period_label' => $period->label(),
                'status_label' => '未提出',
                'submitted_at' => null,
                'is_late' => false,
                'action_label' => '作成',
                'action_url' => '/reports/create?weekly_period_id=' . $period->id,
            ];
        }

        $is_editable = $report->isEditable();

        return [
            'period_id' => $period->id,
            'period_label' => $period->label(),
            'status_label' => $report->status->label(),
            'submitted_at' => $report->submitted_at?->format('Y/m/d H:i'),
            'is_late' => $report->is_late,
            'action_label' => $is_editable === true ? '編集' : '詳細',
            'action_url' => $is_editable === true
                ? '/reports/' . $report->id . '/edit'
                : '/reports/' . $report->id,
        ];
    }

    private function submittedMessage(WeeklyReport $weekly_report): string
    {
        return $weekly_report->is_late === true
            ? '週報を提出しました。提出期限を過ぎているため、遅延として記録しました。'
            : '週報を提出しました。';
    }

    /**
     * 一覧の絞り込みに使う年月の選択肢を組み立てる。
     *
     * @return array<int, array<string, string>>
     */
    private function monthOptions(): array
    {
        return WeeklyPeriod::query()
            ->latestFirst()
            ->get()
            ->map(static fn (WeeklyPeriod $period): string => $period->start_date->format('Y-m'))
            ->unique()
            ->values()
            ->map(static fn (string $month): array => [
                'value' => $month,
                'label' => str_replace('-', '年', $month) . '月',
            ])
            ->all();
    }
}
