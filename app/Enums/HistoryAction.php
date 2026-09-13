<?php

namespace App\Enums;

enum HistoryAction: string
{
    case SUBMIT = 'submit';
    case APPROVE = 'approve';
    case RETURN_REPORT = 'return';
    case CANCEL_APPROVAL = 'cancel_approval';

    public function label(): string
    {
        return match ($this) {
            self::SUBMIT => '提出',
            self::APPROVE => '承認',
            self::RETURN_REPORT => '差し戻し',
            self::CANCEL_APPROVAL => '承認取り消し',
        };
    }

    /**
     * 理由の入力が必須の操作か（BR-11）
     */
    public function requiresReason(): bool
    {
        return $this === self::RETURN_REPORT || $this === self::CANCEL_APPROVAL;
    }
}
