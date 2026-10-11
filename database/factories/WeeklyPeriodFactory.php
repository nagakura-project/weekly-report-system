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
     * 既定は当週。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return WeeklyPeriod::attributesForWeekOf(Carbon::today());
    }

    /**
     * 指定日が属する週の期間として作成する。
     */
    public function forWeekOf(CarbonInterface $date): static
    {
        return $this->state(fn (): array => WeeklyPeriod::attributesForWeekOf($date));
    }

    /**
     * 提出期限を過ぎた週として作成する。
     */
    public function deadlinePassed(): static
    {
        return $this->forWeekOf(Carbon::today()->subWeeks(2));
    }
}
