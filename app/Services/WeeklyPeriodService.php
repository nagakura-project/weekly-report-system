<?php

namespace App\Services;

use App\Models\WeeklyPeriod;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class WeeklyPeriodService
{
    /**
     * 本日が属する週次期間を取得する。
     */
    public function getCurrent(): ?WeeklyPeriod
    {
        $start_date = Carbon::today()->startOfWeek(CarbonInterface::MONDAY);

        return WeeklyPeriod::query()
            ->whereDate('start_date', $start_date)
            ->first();
    }

    /**
     * 指定日が属する週の週次期間を生成する（BR-01 / BR-03）。
     * 既に存在する場合は生成せず、既存のレコードを返す（FR-RMD-21）。
     */
    public function generateFor(CarbonInterface $date): WeeklyPeriod
    {
        $start_date = $date->copy()->startOfWeek(CarbonInterface::MONDAY);
        $end_date = $start_date->copy()->endOfWeek(CarbonInterface::SUNDAY);

        // firstOrCreate は start_date を文字列として突き合わせるため、DATE 型の
        // 格納形式が異なる環境（SQLite など）では既存レコードを見つけられず
        // 二重生成になる。日付としての比較で存在確認する。
        $existing_period = WeeklyPeriod::query()
            ->whereDate('start_date', $start_date)
            ->first();

        if ($existing_period !== null) {
            return $existing_period;
        }

        return WeeklyPeriod::query()->create([
            'start_date' => $start_date->toDateString(),
            'end_date' => $end_date->toDateString(),
            'submission_deadline' => $end_date->copy()->addDay()->setTime(9, 0),
        ]);
    }
}
