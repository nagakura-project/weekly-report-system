<?php

namespace Database\Seeders;

use App\Models\ReminderSetting;
use Illuminate\Database\Seeder;

class ReminderSettingSeeder extends Seeder
{
    /**
     * リマインド設定は1レコードのみ保持する（RM-3）。
     */
    public function run(): void
    {
        if (ReminderSetting::query()->exists() === true) {
            return;
        }

        ReminderSetting::query()->create([
            'is_enabled' => true,
            'send_time' => '09:30:00',
        ]);
    }
}
