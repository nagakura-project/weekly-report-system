<?php

namespace App\Console\Commands;

use App\Services\WeeklyPeriodService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerateWeeklyPeriodsCommand extends Command
{
    protected $signature = 'weekly-period:generate {--date= : 生成対象の基準日（未指定なら本日）}';

    protected $description = '当週の週次期間を生成する';

    public function handle(WeeklyPeriodService $weekly_period_service): int
    {
        $base_date = $this->option('date') === null
            ? Carbon::today()
            : Carbon::parse($this->option('date'));

        $period = $weekly_period_service->generateFor($base_date);

        $this->info(sprintf(
            '週次期間: %s 〜 %s（提出期限 %s）',
            $period->start_date->format('Y/m/d'),
            $period->end_date->format('Y/m/d'),
            $period->submission_deadline->format('Y/m/d H:i')
        ));

        return self::SUCCESS;
    }
}
