<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReminderSetting extends Model
{
    protected $fillable = [
        'is_enabled',
        'send_time',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * 設定は1レコードのみを扱う（RM-3）
     */
    public static function current(): self
    {
        return self::query()->orderBy('id')->firstOrFail();
    }
}
