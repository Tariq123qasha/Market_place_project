<?php

namespace App\Console\Commands\Delivery;

use App\Models\DeliveryAgent;
use App\Services\Delivery\DeliveryPerformanceService;
use Illuminate\Console\Command;

class AggregateDailyPerformanceCommand extends Command
{
    protected $signature = 'delivery:aggregate-daily-performance {--date=}';
    protected $description = 'تجميع الأداء اليومي للمندوبين';

    public function handle(DeliveryPerformanceService $service): int
    {
        $date = $this->option('date') ?: now()->yesterday()->toDateString();

        $this->info("Aggregating performance for {$date}...");

        $count = 0;
        DeliveryAgent::query()
            ->where('status', 'active')
            ->chunkById(100, function ($agents) use ($service, $date, &$count) {
                foreach ($agents as $agent) {
                    $service->updateDaily($agent, $date);
                    $count++;
                }
            });

        $this->info("✅ Processed {$count} agents");
        return self::SUCCESS;
    }
}