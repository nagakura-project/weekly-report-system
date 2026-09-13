<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Requests\Export\ExportReportRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\ReportExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $report_export_service,
    ) {
    }

    /**
     * CSV-01 出力条件の指定画面を表示する。
     */
    public function index(Request $request): \Inertia\Response
    {
        $user = $request->user();

        $conditions = [
            'from' => $request->query('from', Carbon::today()->startOfMonth()->toDateString()),
            'to' => $request->query('to', Carbon::today()->endOfMonth()->toDateString()),
            'statuses' => $request->query('statuses', array_column(ReportStatus::options(), 'value')),
            'department_id' => $request->query('department_id'),
            'user_id' => $request->query('user_id'),
        ];

        return Inertia::render('Export/Index', [
            'conditions' => $conditions,
            'status_options' => ReportStatus::options(),
            'is_admin' => $user->isAdmin(),
            // 管理者のみ部署・提出者で絞り込める（BR-15）
            'department_options' => $user->isAdmin() !== true ? [] : Department::query()
                ->orderBy('sort_order')
                ->get()
                ->map(static fn (Department $department): array => [
                    'value' => (string) $department->id,
                    'label' => $department->name,
                ])->all(),
            'user_options' => $user->isAdmin() !== true ? [] : User::query()
                ->orderBy('employee_number')
                ->get()
                ->map(static fn (User $target_user): array => [
                    'value' => (string) $target_user->id,
                    'label' => $target_user->name . '（' . $target_user->employee_number . '）',
                ])->all(),
            'target_count' => $this->report_export_service->countTarget($user, $conditions),
        ]);
    }

    /**
     * CSVを出力する（FR-CSV-01〜06）。
     */
    public function store(ExportReportRequest $request): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        $conditions = $request->validated();

        // 0件のときは出力せずメッセージを返す（FR-CSV-06）
        if ($this->report_export_service->countTarget($user, $conditions) === 0) {
            return redirect()->back()->with('error', '該当する週報がありません。');
        }

        return $this->report_export_service->export($user, $conditions);
    }
}
