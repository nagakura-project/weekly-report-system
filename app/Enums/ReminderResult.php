<?php

namespace App\Enums;

enum ReminderResult: string
{
    case SUCCESS = 'success';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::SUCCESS => '成功',
            self::FAILED => '失敗',
        };
    }
}
