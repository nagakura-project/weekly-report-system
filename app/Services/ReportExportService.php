<?php

namespace App\Services;

use App\Models\User;
use App\Models\WeeklyReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    /**
     * CSVの見出し行（画面設計書 CSV-01 の出力項目）。
     *
     * @var array<int, string>
     */
    private const HEADER = [
        '社員番号',
        '氏名',
        '部署',
        '対象週開始日',
        '対象週終了日',
        '状態',
        '提出日時',
        '遅延',
        '承認者',
        '承認日時',
        '今週の実績',
        '来週の予定',
        '課題・相談事項',
    ];

    /**
     * 出力対象の件数を取得する（CSV-01 の件数表示用）。
     *
     * @param  array<string, mixed>  $conditions
     */
    public function countTarget(User $user, array $conditions): int
    {
        return $this->buildQuery($user, $conditions)->count();
    }

    /**
     * 条件に合致する週報をCSVで出力する（FR-CSV-01〜05）。
     *
     * @param  array<string, mixed>  $conditions
     */
    public function export(User $user, array $conditions): StreamedResponse
    {
        $query = $this->buildQuery($user, $conditions);
        $file_name = 'weekly_reports_' . Carbon::now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'wb');

            // Excel で文字化けしないよう UTF-8 の BOM を先頭に書き出す（FR-CSV-05）
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADER);

            // 件数が多くなってもメモリを使い切らないよう1件ずつ取り出す
            foreach ($query->cursor() as $weekly_report) {
                fputcsv($handle, $this->toRow($weekly_report));
            }

            fclose($handle);
        }, $file_name, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * メンバーは自分の週報のみを対象とする（BR-14）。管理者は全員分（BR-15）。
     *
     * @param  array<string, mixed>  $conditions
     */
    private function buildQuery(User $user, array $conditions): Builder
    {
        $statuses = $conditions['statuses'] ?? [];
        $department_id = $conditions['department_id'] ?? null;
        $target_user_id = $conditions['user_id'] ?? null;

        return WeeklyReport::query()
            ->select('weekly_reports.*')
            ->join('weekly_periods', 'weekly_periods.id', '=', 'weekly_reports.weekly_period_id')
            ->with(['user.department', 'weeklyPeriod', 'approver'])
            ->when($user->isAdmin() !== true, static function (Builder $query) use ($user): void {
                $query->where('weekly_reports.user_id', $user->id);
            })
            ->when($user->isAdmin() === true && $department_id !== null && $department_id !== '', static function (Builder $query) use ($department_id): void {
                $query->whereHas('user', static fn (Builder $user_query) => $user_query->where('department_id', $department_id));
            })
            ->when($user->isAdmin() === true && $target_user_id !== null && $target_user_id !== '', static function (Builder $query) use ($target_user_id): void {
                $query->where('weekly_reports.user_id', $target_user_id);
            })
            ->whereDate('weekly_periods.start_date', '>=', $conditions['from'])
            ->whereDate('weekly_periods.start_date', '<=', $conditions['to'])
            ->whereIn('weekly_reports.status', $statuses)
            ->orderByDesc('weekly_periods.start_date')
            ->orderBy('weekly_reports.user_id');
    }

    /**
     * @return array<int, string>
     */
    private function toRow(WeeklyReport $weekly_report): array
    {
        return [
            $weekly_report->user->employee_number,
            $weekly_report->user->name,
            $weekly_report->user->department?->name ?? '',
            $weekly_report->weeklyPeriod->start_date->format('Y/m/d'),
            $weekly_report->weeklyPeriod->end_date->format('Y/m/d'),
            $weekly_report->status->label(),
            $weekly_report->submitted_at?->format('Y/m/d H:i') ?? '',
            $weekly_report->is_late === true ? 'はい' : 'いいえ',
            $weekly_report->approver?->name ?? '',
            $weekly_report->approved_at?->format('Y/m/d H:i') ?? '',
            $weekly_report->achievement ?? '',
            $weekly_report->plan ?? '',
            $weekly_report->issue ?? '',
        ];
    }
}
