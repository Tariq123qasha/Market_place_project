<?php

namespace App\Console\Commands\Delivery;

use App\Jobs\Delivery\ReleaseHeldCommissionsJob;
use Illuminate\Console\Command;

class ReleaseHeldCommissionsCommand extends Command
{
    protected $signature = 'delivery:release-held-commissions';
    protected $description = 'تحرير العمولات المعلقة بعد فترة الاحتفاظ';

    public function handle(): int
    {
        $this->info('Dispatching ReleaseHeldCommissionsJob...');
        ReleaseHeldCommissionsJob::dispatch()->onQueue('delivery-commission');
        $this->info('✅ Dispatched');
        return self::SUCCESS;
    }
}