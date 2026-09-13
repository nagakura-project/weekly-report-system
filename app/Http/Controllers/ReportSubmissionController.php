<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\SubmitReportRequest;
use App\Models\WeeklyReport;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;

class ReportSubmissionController extends Controller
{
    public function __construct(
        private readonly ReportService $report_service,
    ) {
    }

    /**
     * 保存済みの週報を提出する（FR-RPT-07）。
     */
    public function store(SubmitReportRequest $request, WeeklyReport $report): RedirectResponse
    {
        $this->authorize('submit', $report);

        $this->report_service->submit($report, $request->user());

        $message = $report->fresh()->is_late === true
            ? '週報を提出しました。提出期限を過ぎているため、遅延として記録しました。'
            : '週報を提出しました。';

        return redirect('/reports')->with('success', $message);
    }
}
