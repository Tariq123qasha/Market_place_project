<?php

namespace App\Jobs\Delivery;

use App\Models\DeliveryAgentLocation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * CleanupOldLocationsJob — حذف سجلات GPS القديمة.
 *
 * الافتراضي: احتفظ 90 يوماً.
 */
class CleanupOldLocationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function handle(): void
    {
        $retentionDays = config('delivery.location_retention_days', 90);
        $cutoff = now()->subDays($retentionDays);

        $deleted = 0;

        do {
            $count = DeliveryAgentLocation::where('recorded_at', '<', $cutoff)
                ->limit(1000)
                ->delete();

            $deleted += $count;
        } while ($count > 0);

        Log::info('CleanupOldLocations completed', [
            'deleted' => $deleted,
            'older_than_days' => $retentionDays,
        ]);
    }
}