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
        return WeeklyPeriod::query()
            ->where('start_date', WeeklyPeriod::startDateOfWeek(Carbon::today())->toDateString())
            ->first();
    }

    /**
     * 指定日が属する週の週次期間を生成する（BR-01 / BR-03）。
     * 既に存在する場合は生成せず、既存のレコードを返す（FR-RMD-21）。
     */
    public function generateFor(CarbonInterface $date): WeeklyPeriod
    {
        $attributes = WeeklyPeriod::attributesForWeekOf($date);

        return WeeklyPeriod::query()->firstOrCreate(
            ['start_date' => $attributes['start_date']],
            $attributes
        );
    }
}
