<?php

namespace App\Models;

use App\Casts\DateOnly;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class WeeklyPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'start_date',
        'end_date',
        'submission_deadline',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => DateOnly::class,
            'end_date' => DateOnly::class,
            'submission_deadline' => 'datetime',
        ];
    }

    /**
     * 指定日が属する週の開始日（月曜、BR-01）
     */
    public static function startDateOfWeek(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->startOfWeek(CarbonInterface::MONDAY);
    }

    /**
     * 指定日が属する週の期間（月曜〜日曜、BR-01）と提出期限（翌日 9:00、BR-03）
     *
     * @return array{start_date: string, end_date: string, submission_deadline: CarbonInterface}
     */
    public static function attributesForWeekOf(CarbonInterface $date): array
    {
        $start_date = self::startDateOfWeek($date);
        $end_date = $start_date->copy()->endOfWeek(CarbonInterface::SUNDAY);

        return [
            'start_date' => $start_date->toDateString(),
            'end_date' => $end_date->toDateString(),
            'submission_deadline' => $end_date->copy()->addDay()->setTime(9, 0),
        ];
    }

    public function weeklyReports(): HasMany
    {
        return $this->hasMany(WeeklyReport::class);
    }

    public function reminderLogs(): HasMany
    {
        return $this->hasMany(ReminderLog::class);
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('start_date');
    }

    /**
     * 提出期限を過ぎているか（BR-04）
     */
    public function isDeadlinePassed(?Carbon $now = null): bool
    {
        return ($now ?? now())->greaterThan($this->submission_deadline);
    }

    /**
     * 画面表示用の対象週ラベル（画面設計書 4.4）
     */
    public function label(): string
    {
        return $this->start_date->format('Y/m/d') . '(' . $this->japaneseDayOfWeek($this->start_date) . ') 〜 '
            . $this->end_date->format('m/d') . '(' . $this->japaneseDayOfWeek($this->end_date) . ')';
    }

    private function japaneseDayOfWeek(Carbon $date): string
    {
        return ['日', '月', '火', '水', '木', '金', '土'][$date->dayOfWeek];
    }
}
