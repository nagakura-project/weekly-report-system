<?php

namespace App\Models;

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
            'start_date' => 'date',
            'end_date' => 'date',
            'submission_deadline' => 'datetime',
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
