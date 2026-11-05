<?php

namespace App\Jobs\Delivery;

use App\Models\DeliveryAgent;
use App\Notifications\Delivery\DeliveryDocumentExpiringNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * NotifyExpiringDocumentsJob — تنبيه الوثائق قريبة الانتهاء.
 *
 * يُشغّل يومياً. يفحص:
 *  - national_id_expiry
 *  - driver_license_expiry
 *  - vehicle.registration_expiry
 *  - vehicle.insurance_expiry
 */
class NotifyExpiringDocumentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 180;

    public function handle(): void
    {
        $warningDays = 30;
        $criticalDays = 7;
        $cutoff = now()->addDays($warningDays);
        $criticalCutoff = now()->addDays($criticalDays);

        $agents = DeliveryAgent::query()
            ->where('status', 'active')
            ->where(function ($q) use ($cutoff) {
                $q->whereBetween('national_id_expiry', [now(), $cutoff])
                  ->orWhereBetween('driver_license_expiry', [now(), $cutoff]);
            })
            ->get();

        foreach ($agents as $agent) {
            $expiring = [];

            $this->checkExpiry($agent, 'national_id_expiry', 'الهوية الوطنية', $criticalCutoff, $expiring);
            $this->checkExpiry($agent, 'driver_license_expiry', 'رخصة القيادة', $criticalCutoff, $expiring);

            $vehicle = $agent->vehicle ?? [];
            if (!empty($vehicle['registration_expiry'])) {
                $date = \Carbon\Carbon::parse($vehicle['registration_expiry']);
                if ($date->between(now(), $cutoff)) {
                    $expiring[] = [
                        'name' => 'استمارة المركبة',
                        'date' => $date->toDateString(),
                        'critical' => $date->lt($criticalCutoff),
                    ];
                }
            }
            if (!empty($vehicle['insurance_expiry'])) {
                $date = \Carbon\Carbon::parse($vehicle['insurance_expiry']);
                if ($date->between(now(), $cutoff)) {
                    $expiring[] = [
                        'name' => 'تأمين المركبة',
                        'date' => $date->toDateString(),
                        'critical' => $date->lt($criticalCutoff),
                    ];
                }
            }

            if (!empty($expiring)) {
                try {
                    $agent->user?->notify(new DeliveryDocumentExpiringNotification($agent, $expiring));
                } catch (\Throwable $e) {
                    Log::warning('Notify document expiry failed', [
                        'agent_id' => $agent->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        Log::info('NotifyExpiringDocuments completed', ['checked' => $agents->count()]);
    }

    private function checkExpiry(DeliveryAgent $agent, string $field, string $label, $criticalCutoff, array &$expiring): void
    {
        $date = $agent->{$field};
        if (!$date) return;

        if ($date->between(now(), now()->addDays(30))) {
            $expiring[] = [
                'name' => $label,
                'date' => $date->toDateString(),
                'critical' => $date->lt($criticalCutoff),
            ];
        }
    }
}