<?php

namespace Database\Seeders\Delivery;

use App\Models\DeliveryAgent;
use App\Models\DeliveryAgentShift;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeliveryShiftSeeder extends Seeder
{
    /**
     * 7 أيام × 5 مندوبين = 35 shift
     * كل مندوب له وردية في كل يوم من الأسبوع القادم
     */
    public function run(): void
    {
        $agents = DeliveryAgent::where('status', 'active')->get();

        if ($agents->isEmpty()) {
            $this->command->warn('⏭️ No active agents. Run DeliveryAgentSeeder first.');
            return;
        }

        $startDate = Carbon::today();
        $shiftPatterns = [
            // Day → shift_code
            0 => 'MORNING',    // الأحد
            1 => 'MORNING',    // الاثنين
            2 => 'EVENING',    // الثلاثاء
            3 => 'MORNING',    // الأربعاء
            4 => 'EVENING',    // الخميس
            5 => 'MORNING',    // الجمعة
            6 => 'EVENING',    // السبت
        ];

        $shiftTimes = [
            'MORNING' => ['08:00:00', '16:00:00'],
            'EVENING' => ['16:00:00', '23:00:00'],
            'NIGHT'   => ['23:00:00', '07:00:00'],
        ];

        $created = 0;

        DB::transaction(function () use ($agents, $startDate, $shiftPatterns, $shiftTimes, &$created) {
            foreach ($agents as $agent) {
                for ($day = 0; $day < 7; $day++) {
                    $date = $startDate->copy()->addDays($day);
                    $shiftCode = $shiftPatterns[$day];
                    [$start, $end] = $shiftTimes[$shiftCode];

                    // Skip if already exists
                    $exists = DeliveryAgentShift::where('agent_id', $agent->id)
                        ->whereDate('shift_date', $date)
                        ->where('shift_code', $shiftCode)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DeliveryAgentShift::create([
                        'agent_id'      => $agent->id,
                        'shift_code'    => $shiftCode . '-' . $agent->id . '-' . $date->format('Ymd'),
                        'shift_date'    => $date,
                        'planned_start' => $start,
                        'planned_end'   => $end,
                        'status'        => 'scheduled',
                        'break_minutes' => 60,
                    ]);

                    $created++;
                }
            }
        });

        $this->command->info("✅ Delivery shifts: {$created} new, " . DeliveryAgentShift::count() . " total");
        $this->command->info("   Shifts scheduled for next 7 days: "
            . DeliveryAgentShift::where('shift_date', '>=', today())->count());
    }
}