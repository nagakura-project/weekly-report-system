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

        return WeeklyPeriod::query()->firstOrCreate(
            ['start_date' => $start_date->toDateString()],
            [
                'end_date' => $end_date->toDateString(),
                'submission_deadline' => $end_date->copy()->addDay()->setTime(9, 0),
            ]
        );
    }
}
