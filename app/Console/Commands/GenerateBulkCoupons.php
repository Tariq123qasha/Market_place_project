<?php

namespace App\Console\Commands;

use App\Models\Promotion;
use App\Services\BulkCouponGenerator;
use Illuminate\Console\Command;

class GenerateBulkCoupons extends Command
{
    protected $signature = 'promotions:generate-coupons {promotionId} {count} {--length=8}';
    protected $description = 'توليد أكواد كوبونات جماعية لعرض معين';

    public function handle(BulkCouponGenerator $generator): int
    {
        $promotion = Promotion::findOrFail($this->argument('promotionId'));
        $count = (int) $this->argument('count');
        $length = (int) $this->option('length');

        if ($count > 10000) {
            $this->error('الحد الأقصى هو 10,000 كود');
            return self::FAILURE;
        }

        $result = $generator->generate($promotion, $count, $length);

        $this->info("تم توليد {$result['count']} كود بنجاح");
        $this->info("Batch ID: {$result['batch_id']}");
        $this->table(['Code'], array_map(fn($code) => [$code], $result['codes']));

        return self::SUCCESS;
    }
}