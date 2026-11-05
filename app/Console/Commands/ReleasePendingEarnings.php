<?php

namespace App\Console\Commands;

use App\Models\BranchEarning;
use App\Services\WalletService;
use Illuminate\Console\Command;

class ReleasePendingEarnings extends Command
{
    protected $signature = 'wallet:release-pending-earnings';
    protected $description = 'تحرير الأرباح المعلقة بعد انتهاء فترة التعليق';

    public function handle(WalletService $walletService): int
    {
        $earnings = BranchEarning::where('status', 'pending')
            ->whereNotNull('holding_period_ends_at')
            ->where('holding_period_ends_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($earnings as $earning) {
            try {
                $walletService->releaseEarnings($earning);
                $earning->branch->user->notify(new \App\Notifications\EarningsAvailableNotification($earning));
                $count++;
            } catch (\Exception $e) {
                \Log::error('Failed to release earning: ' . $e->getMessage(), [
                    'earning_id' => $earning->id,
                ]);
            }
        }

        $this->info("تم تحرير {$count} أرباح معلقة.");

        return Command::SUCCESS;
    }
}