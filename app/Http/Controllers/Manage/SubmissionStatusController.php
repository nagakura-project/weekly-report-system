<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Services\SubmissionStatusService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SubmissionStatusController extends Controller
{
    /**
     * 表示できる週数（画面設計書 RMD-01）。
     */
    private const ALLOWED_WEEK_COUNTS = [4, 8, 12];

    public function __construct(
        private readonly SubmissionStatusService $submission_status_service,
    ) {
    }

    /**
     * RMD-01 提出状況マトリクスを表示する。
     */
    public function index(Request $request): \Inertia\Response
    {
        $week_count = (int) $request->query('week_count', 8);

        if (in_array($week_count, self::ALLOWED_WEEK_COUNTS, true) !== true) {
            $week_count = 8;
        }

        $department_id = $request->query('department_id');

        $matrix = $this->submission_status_service->getMatrix($week_count, $department_id);

        return Inertia::render('Manage/SubmissionStatus/Index', [
            'periods' => $matrix['periods'],
            'rows' => $matrix['rows'],
            'conditions' => [
                'week_count' => $week_count,
                'department_id' => $department_id,
            ],
            'week_count_options' => array_map(
                static fn (int $count): array => ['value' => $count, 'label' => '直近' . $count . '週'],
                self::ALLOWED_WEEK_COUNTS
            ),
            'department_options' => Department::query()
                ->orderBy('sort_order')
                ->get()
                ->map(static fn (Department $department): array => [
                    'value' => (string) $department->id,
                    'label' => $department->name,
                ])->all(),
        ]);
    }
}
