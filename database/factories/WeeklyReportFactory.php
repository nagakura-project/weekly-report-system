<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\User;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyReport>
 */
class WeeklyReportFactory extends Factory
{
    protected $model = WeeklyReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'weekly_period_id' => WeeklyPeriod::factory(),
            'achievement' => 'A社サイトの画面設計を完了した。',
            'plan' => '実装フェーズに着手する。',
            'issue' => null,
            'status' => ReportStatus::DRAFT,
            'submitted_at' => null,
            'is_late' => false,
            'approved_by' => null,
            'approved_at' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state([
            'status' => ReportStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);
    }

    public function approved(User $approver): static
    {
        return $this->submitted()->state([
            'status' => ReportStatus::APPROVED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);
    }

    public function returned(): static
    {
        return $this->submitted()->state([
            'status' => ReportStatus::RETURNED,
        ]);
    }
}
