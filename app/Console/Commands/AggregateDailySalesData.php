<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Illuminate\Console\Command;

class AggregateDailySalesData extends Command
{
    protected $signature = 'reports:aggregate-daily-sales {date?}';
    protected $description = 'تجميع بيانات المبيعات اليومية للمنصة والفروع';

    public function handle(ReportService $reportService): int
    {
        $date = $this->argument('date');

        $reportService->aggregateDailySales($date);

        $this->info('تم تجميع بيانات المبيعات اليومية بنجاح.');

        return Command::SUCCESS;
    }
}