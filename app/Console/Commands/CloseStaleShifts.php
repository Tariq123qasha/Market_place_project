<?php

namespace App\Console\Commands;

use App\Models\DeliveryAgentShift;
use Illuminate\Console\Command;

class CloseStaleShifts extends Command
{
    protected $signature = 'shifts:close-stale
                            {--hours=16 : الساعات القصوى قبل الإغلاق التلقائي}
                            {--dry-run : عرض الورديات فقط دون إغلاق}';

    protected $description = 'إغلاق الورديات المتروكة تلقائياً (المندوب نسي الخروج)';

    public function handle(): int
    {
        $hours  = (int) $this->option('hours');
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subHours($hours);

        $this->info("🔍 البحث عن ورديات نشطة منذ أكثر من {$hours} ساعة...");

        if ($dryRun) {
            $this->warn('⚠️ وضع dry-run — لن يتم أي تعديل');
        }

        $shifts = DeliveryAgentShift::query()
            ->where('status', 'active')
            ->whereNull('check_out_at')
            ->whereNotNull('check_in_at')
            ->where('check_in_at', '<', $cutoff)
            ->with('agent')
            ->get();

        if ($shifts->isEmpty()) {
            $this->info('✅ لا توجد ورديات متروكة.');
            return self::SUCCESS;
        }

        $this->info("📋 عدد الورديات المتروكة: {$shifts->count()}");
        $this->newLine();

        $closed = 0;
        $failed = 0;

        foreach ($shifts as $shift) {
            try {
                $now = now();

                // ═══════════════════════════════════════════════════
                // حساب الوقت بناءً على check_in_at
                // ═══════════════════════════════════════════════════
                $totalMinutes  = (int) $shift->check_in_at->diffInMinutes($now);
                $breakMinutes  = (int) ($shift->break_minutes ?? 0);

                // ⚠️ لو الوردية > 24 ساعة → استخدم 8 ساعات افتراضية
                if ($totalMinutes > 24 * 60) {
                    $totalMinutes = (int) config('agent.default_shift_hours', 8) * 60;
                    $note = "[إغلاق تلقائي — وردية متروكة > 24 ساعة، استُخدم الوقت الافتراضي]";
                } else {
                    $note = "[إغلاق تلقائي — تجاوز {$hours} ساعة]";
                }

                $workedMinutes = max(0, $totalMinutes - $breakMinutes);
                $workedHours   = round($workedMinutes / 60, 2);

                $this->line(sprintf(
                    "  %s #%d — Agent #%d — في: %s — العمل: %s س",
                    $dryRun ? '🔍' : '📋',
                    $shift->id,
                    $shift->agent_id,
                    $shift->check_in_at->format('Y-m-d H:i'),
                    $workedHours
                ));

                if ($dryRun) {
                    continue;
                }

                // ═══════════════════════════════════════════════════
                // إغلاق الوردية
                // ═══════════════════════════════════════════════════
                $shift->update([
                    'status'       => 'completed',       // ⚠️ القيمة المسموحة
                    'check_out_at' => $now,
                    'actual_end'   => $now,
                    'worked_hours' => $workedHours,
                    'notes'        => trim(
                        ($shift->notes ?? '') . "\n" . $note
                    ),
                ]);

                // ═══════════════════════════════════════════════════
                // إعادة تعيين المندوب
                // ═══════════════════════════════════════════════════
                if ($shift->agent) {
                    $shift->agent->update([
                        'in_shift'         => false,
                        'current_shift_id' => null,
                        'presence'         => 'offline',
                        'workload'         => 'unavailable',
                    ]);
                }

                // ═══════════════════════════════════════════════════
                // إغلاق المهام النشطة للمندوب
                // ═══════════════════════════════════════════════════
                $this->releaseActiveTasks($shift->agent_id);

                $closed++;

            } catch (\Throwable $e) {
                $this->error("  ❌ #{$shift->id}: {$e->getMessage()}");
                \Log::error('Failed to auto-close shift', [
                    'shift_id' => $shift->id,
                    'error'    => $e->getMessage(),
                    'file'     => $e->getFile(),
                    'line'     => $e->getLine(),
                ]);
                $failed++;
            }
        }

        $this->newLine();
        $this->info('═══════════════════════════════════');
        if ($dryRun) {
            $this->warn("🔍 وضع المعاينة: {$shifts->count()} وردية ستُغلق");
        } else {
            $this->info("✅ أُغلقت: {$closed}");
            if ($failed > 0) {
                $this->error("❌ فشلت: {$failed}");
            }
        }
        $this->info('═══════════════════════════════════');

        return self::SUCCESS;
    }

    /**
     * إرجاع المهام النشطة للمندوب إلى قائمة الانتظار.
     */
    protected function releaseActiveTasks(int $agentId): void
    {
        $released = \App\Models\DeliveryTask::where('agent_id', $agentId)
            ->whereNotIn('status', ['delivered', 'cancelled', 'returned_to_origin'])
            ->update([
                'agent_id'    => null,
                'status'      => 'pending_assignment',
                'assigned_at' => null,
                'accepted_at' => null,
            ]);

        if ($released > 0) {
            \Log::info('Released active tasks from stale agent', [
                'agent_id' => $agentId,
                'count'    => $released,
            ]);
        }
    }
}
