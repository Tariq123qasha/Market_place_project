<?php

namespace App\Console\Commands;

use App\Models\ReportSchedule;
use App\Models\SavedReport;
use App\Services\ReportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GenerateScheduledReports extends Command
{
    protected $signature = 'reports:generate-scheduled';
    protected $description = 'توليد التقارير المجدولة المستحقة وحفظها';

    public function handle(ReportService $reportService): int
    {
        $schedules = ReportSchedule::where('is_active', true)
            ->where('next_generation_at', '<=', now())
            ->get();

        $generated = 0;

        foreach ($schedules as $schedule) {
            try {
                // 1. تحديد النطاق الزمني حسب نوع التكرار
                [$dateFrom, $dateTo] = $this->getDateRangeForSchedule($schedule);

                // 2. توليد بيانات التقرير
                $data = $reportService->generateReportData(
                    $schedule->report_type,
                    $dateFrom,
                    $dateTo
                );

                if (!empty($data['rows'])) {
                    // 3. حفظ التقرير كملف CSV
                    $fileName = $this->generateFileName($schedule);
                    $filePath = $this->storeCsv($data, $fileName);

                    // 4. تسجيل التقرير المحفوظ
                    SavedReport::create([
                        'user_id' => $schedule->user_id,
                        'name' => $schedule->report_name,
                        'report_type' => $schedule->report_type,
                        'parameters' => $schedule->parameters,
                        'file_name' => $fileName,
                        'file_url' => Storage::url($filePath),
                        'file_size' => Storage::size($filePath),
                        'status' => 'completed',
                        'generated_at' => now(),
                        'data_from' => $dateFrom,
                        'data_to' => $dateTo,
                    ]);
                }

                // 5. تحديث الجدولة
                $schedule->update([
                    'last_generated_at' => now(),
                    'next_generation_at' => $this->calculateNextGeneration($schedule),
                ]);

                $generated++;
            } catch (\Exception $e) {
                Log::error('Scheduled report generation failed', [
                    'schedule_id' => $schedule->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("تم توليد {$generated} تقرير مجدول.");

        return Command::SUCCESS;
    }

    /**
     * حساب تاريخ الدفع التالي بناءً على دورة الفوترة.
     */
    private function calculateNextGeneration(ReportSchedule $schedule): \Carbon\Carbon
    {
        $next = now();

        return match ($schedule->frequency) {
            'daily' => $next->addDay(),
            'weekly' => $next->addWeek(),
            'monthly' => $next->addMonth(),
            'quarterly' => $next->addQuarter(),
            default => $next->addDay(),
        };
    }

    /**
     * تحديد نطاق التاريخ المناسب حسب تواتر الجدولة.
     */
    private function getDateRangeForSchedule(ReportSchedule $schedule): array
    {
        $now = now();
        $to = $now->format('Y-m-d');

        $from = match ($schedule->frequency) {
            'daily' => $now->copy()->subDay()->format('Y-m-d'),
            'weekly' => $now->copy()->subWeek()->format('Y-m-d'),
            'monthly' => $now->copy()->subMonth()->format('Y-m-d'),
            'quarterly' => $now->copy()->subQuarter()->format('Y-m-d'),
            default => $now->copy()->subMonth()->format('Y-m-d'),
        };

        return [$from, $to];
    }

    /**
     * توليد اسم ملف فريد للتقرير.
     */
    private function generateFileName(ReportSchedule $schedule): string
    {
        return 'report-' . Str::slug($schedule->report_name) . '-' . now()->format('Ymd-His') . '.csv';
    }

    /**
     * حفظ بيانات التقرير كملف CSV وإرجاع المسار النسبي.
     */
    private function storeCsv(array $data, string $fileName): string
    {
        $path = 'reports/' . $fileName;
        $fullPath = storage_path('app/public/' . $path);

        if (!file_exists(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        $file = fopen($fullPath, 'w');
        fputcsv($file, $data['headers'] ?? []);
        foreach ($data['rows'] ?? [] as $row) {
            fputcsv($file, $row);
        }
        fclose($file);

        return $path;
    }
}