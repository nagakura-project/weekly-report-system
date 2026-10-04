<?php

namespace Database\Factories;

use App\Models\WeeklyPeriod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<WeeklyPeriod>
 */
class WeeklyPeriodFactory extends Factory
{
    protected $model = WeeklyPeriod::class;

    /**
     * 既定は当週。提出期限は対象週の翌日 9:00（BR-03）。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return $this->attributesForWeekOf(Carbon::today());
    }

    /**
     * 指定日が属する週の期間として作成する。
     */
    public function forWeekOf(CarbonInterface $date): static
    {
        return $this->state(fn (array $attributes): array => $this->attributesForWeekOf($date));
    }

    /**
     * 提出期限を過ぎた週として作成する。
     */
    public function deadlinePassed(): static
    {
        return $this->forWeekOf(Carbon::today()->subWeeks(2));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesForWeekOf(CarbonInterface $date): array
    {
        $start_date = $date->copy()->startOfWeek(CarbonInterface::MONDAY);
        $end_date = $start_date->copy()->endOfWeek(CarbonInterface::SUNDAY);

        return [
            'start_date' => $start_date->toDateString(),
            'end_date' => $end_date->toDateString(),
            'submission_deadline' => $end_date->copy()->addDay()->setTime(9, 0),
        ];
    }
}
