<?php

namespace App\Models;

use App\Enums\HistoryAction;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeeklyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'weekly_period_id',
        'achievement',
        'plan',
        'issue',
        'status',
        'submitted_at',
        'is_late',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_late' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function weeklyPeriod(): BelongsTo
    {
        return $this->belongsTo(WeeklyPeriod::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class);
    }

    /**
     * 指定利用者の週報に限定する（BR-14）
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('weekly_reports.user_id', $user->id);
    }

    /**
     * 指定利用者が承認できる週報に限定する（BR-10 / FR-APV-10）
     */
    public function scopeApprovableBy(Builder $query, User $approver): Builder
    {
        return $query
            ->where('user_id', '<>', $approver->id)
            ->whereHas('user', static function (Builder $user_query) use ($approver): void {
                $user_query->where(static function (Builder $inner) use ($approver): void {
                    $inner->where('approver_id', $approver->id)
                        ->orWhere('deputy_approver_id', $approver->id);
                });
            });
    }

    /**
     * 承認待ちの週報に限定する
     */
    public function scopeWaitingApproval(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::SUBMITTED);
    }

    /**
     * 提出者が編集できる状態か（BR-08 / BR-09）
     */
    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isWaitingApproval(): bool
    {
        return $this->status === ReportStatus::SUBMITTED;
    }

    /**
     * 直近の差し戻し理由（RPT-02 の上部に表示する）
     */
    public function latestReturnReason(): ?string
    {
        $history = $this->statusHistories
            ->where('action', HistoryAction::RETURN_REPORT)
            ->sortByDesc('created_at')
            ->first();

        return $history?->reason;
    }
}
