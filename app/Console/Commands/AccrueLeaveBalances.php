<?php

namespace App\Console\Commands;

use App\Services\Leave\LeaveBalanceService;
use Illuminate\Console\Command;

class AccrueLeaveBalances extends Command
{
    protected $signature = 'hr:accrue-leave {--year= : السنة المطلوب معالجتها}';

    protected $description = 'احتساب الاستحقاق الشهري للإجازات وترحيل الأرصدة للسنة التالية';

    public function handle(LeaveBalanceService $balances): int
    {
        $year = $this->option('year') !== null
            ? (int) $this->option('year')
            : (int) now()->year;

        $result = $balances->processYear($year);

        $this->info(sprintf(
            'تمت معالجة %d رصيداً لـ %d موظفاً لسنة %d (الاستحقاق الشهري والترحيل التلقائي).',
            $result['balances'],
            $result['employees'],
            $result['year'],
        ));

        return self::SUCCESS;
    }
}
