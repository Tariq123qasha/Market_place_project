<?php

namespace App\Console\Commands;

use App\Models\ReturnRequest;
use App\Enums\ReturnStatus;
use Illuminate\Console\Command;

class AutoCancelUnshippedReturns extends Command
{
    protected $signature = 'returns:auto-cancel-unshipped';
    protected $description = 'إلغاء طلبات الإرجاع التي لم يشحنها العميل خلال المهلة';

    public function handle(): int
    {
        $count = 0;

        $returns = ReturnRequest::where('status', ReturnStatus::AWAITING_RETURN->value)
            ->where('customer_return_deadline', '<', now())
            ->get();

        foreach ($returns as $return) {
            $return->update([
                'status' => ReturnStatus::CANCELLED->value,
                'cancelled_at' => now(),
            ]);

            \App\Models\ReturnActivityLog::create([
                'return_request_id' => $return->id,
                'action' => 'auto_cancelled',
                'new_status' => ReturnStatus::CANCELLED->value,
                'comment' => 'إلغاء تلقائي لعدم الشحن خلال 7 أيام',
            ]);

            $return->customer->user->notify(new \App\Notifications\ReturnCancelled($return));
            $return->branch->user->notify(new \App\Notifications\ReturnCancelled($return));
            $count++;
        }

        $this->info("تم إلغاء {$count} طلب إرجاع.");
        return self::SUCCESS;
    }
}