<?php

namespace App\Console\Commands;

use App\Models\SupportAgent;
use Illuminate\Console\Command;

class ResetAgentStatuses extends Command
{
    protected $signature = 'tickets:reset-agent-statuses';
    protected $description = 'إعادة تعيين حالة موظفي الدعم إلى offline إذا كانوا غير نشطين';

    public function handle(): int
    {
        $count = 0;

        SupportAgent::where('is_active', true)
            ->where('status', '!=', 'offline')
            ->where('last_active_at', '<', now()->subHours(24))
            ->update(['status' => 'offline']);

        $this->info("تم تحديث حالات الموظفين غير النشطين.");

        return self::SUCCESS;
    }
}