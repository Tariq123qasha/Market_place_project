<?php

namespace App\Console\Commands;

use App\Models\ReturnRequest;
use App\Enums\ReturnStatus;
use Illuminate\Console\Command;

class AutoApproveStaleReturns extends Command
{
    protected $signature = 'returns:auto-approve-stale';
    protected $description = 'الموافقة التلقائية على طلبات الإرجاع المتأخرة';

    public function handle(): int
    {
        $count = 0;

        $returns = ReturnRequest::where('status', ReturnStatus::PENDING_REVIEW->value)
            ->where('branch_response_deadline', '<', now())
            ->get();

        foreach ($returns as $return) {
            $return->update([
                'status' => ReturnStatus::AWAITING_RETURN->value,
                'branch_decision' => \App\Enums\BranchDecision::APPROVED->value,
                'branch_decision_at' => now(),
                'branch_notes' => 'موافقة تلقائية لعدم رد الفرع خلال 48 ساعة',
                'customer_return_deadline' => now()->addDays(7),
            ]);

            $return->customer->user->notify(new \App\Notifications\ReturnApproved($return));
            $return->branch->user->notify(new \App\Notifications\ReturnAutoApproved($return));
            $count++;
        }

        $this->info("تمت الموافقة تلقائياً على {$count} طلب.");
        return self::SUCCESS;
    }
}