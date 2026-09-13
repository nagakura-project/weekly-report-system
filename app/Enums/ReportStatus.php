<?php

namespace App\Enums;

enum ReportStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case RETURNED = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => '下書き',
            self::SUBMITTED => '提出済み',
            self::APPROVED => '承認済み',
            self::RETURNED => '差し戻し',
        };
    }

    /**
     * 提出者が編集できる状態か（BR-08 / BR-09）
     */
    public function isEditable(): bool
    {
        return $this === self::DRAFT || $this === self::RETURNED;
    }

    /**
     * 未提出として扱う状態か（FR-RMD-02）
     */
    public function isUnsubmitted(): bool
    {
        return $this === self::DRAFT;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases()
        );
    }
}
