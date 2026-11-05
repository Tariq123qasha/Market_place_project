<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class AutoCancelPendingOrders extends Command
{
    protected $signature = 'orders:auto-cancel-pending';
    protected $description = 'إلغاء الطلبات المعلقة دفعها تلقائياً بعد 30 دقيقة';

    public function __construct(protected OrderService $orderService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->orderService->autoCancelPendingOrders();

        $this->info("تم إلغاء {$count} طلب معلق الدفع تلقائياً.");

        return Command::SUCCESS;
    }
}