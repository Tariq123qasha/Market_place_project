<?php

namespace App\Console\Commands;

use App\Services\License\LicenseService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class LicenseInfoCommand extends Command
{
    protected $signature = 'license:info {--json : عرض بصيغة JSON}';

    protected $description = 'عرض معلومات مختصرة عن ترخيص المنصة';

    public function handle(LicenseService $licenseService): int
    {
        $info = $licenseService->getInfo();

        if ($this->option('json')) {
            $this->line(json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return self::SUCCESS;
        }

        $this->newLine();

        if ($info['valid'] ?? false) {
            $this->line('✅ <fg=green;options=bold>الترخيص نشط</>');
        } else {
            $this->line('❌ <fg=red;options=bold>الترخيص غير صالح</>');
        }

        $this->newLine();

        $rows = [];

        if (isset($info['customer'])) {
            $rows[] = ['🏢 الشركة', $info['customer']];
        }
        if (isset($info['email'])) {
            $rows[] = ['📧 البريد', $info['email']];
        }
        if (isset($info['domain'])) {
            $rows[] = ['🌐 النطاق', $info['domain']];
        }
        if (isset($info['license_id'])) {
            $rows[] = ['🆔 معرّف الترخيص', $info['license_id']];
        }
        if (isset($info['version'])) {
            $rows[] = ['📦 الإصدار', strtoupper($info['version'])];
        }
        if (isset($info['issued_at'])) {
            $rows[] = ['📅 تاريخ الإصدار', $this->formatDate($info['issued_at'])];
        }
        if (isset($info['expires_at'])) {
            $rows[] = ['⏰ تاريخ الانتهاء', $info['expires_at']];
        }
        if (isset($info['days_until_expiry'])) {
            $days = $info['days_until_expiry'];
            if ($days <= 7) {
                $daysText = '<fg=red>' . $days . ' يوم</>';
            } elseif ($days <= 30) {
                $daysText = '<fg=yellow>' . $days . ' يوم</>';
            } else {
                $daysText = '<fg=green>' . $days . ' يوم</>';
            }
            $rows[] = ['⏳ الأيام المتبقية', $daysText];
        }

        if ($info['valid'] ?? false) {
            $this->table(['البيان', 'القيمة'], $rows);
        } else {
            $this->line('السبب: <fg=red>' . ($info['message'] ?? 'غير معروف') . '</>');
        }

        $this->newLine();

        return ($info['valid'] ?? false) ? self::SUCCESS : self::FAILURE;
    }

    protected function formatDate(?string $date): string
    {
        if (!$date) return '-';
        try {
            return Carbon::parse($date)->format('Y-m-d');
        } catch (\Exception $e) {
            return $date;
        }
    }
}
