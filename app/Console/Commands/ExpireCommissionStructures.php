<?php

namespace App\Console\Commands;

use App\Models\CommissionStructure;
use Illuminate\Console\Command;

class ExpireCommissionStructures extends Command
{
    protected $signature = 'commissions:expire-structures';
    protected $description = 'تعطيل هياكل العمولات المنتهية الصلاحية';

    public function handle(): int
    {
        $count = CommissionStructure::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);

        $this->info("تم تعطيل {$count} هيكل عمولة منتهي الصلاحية.");

        return Command::SUCCESS;
    }
}