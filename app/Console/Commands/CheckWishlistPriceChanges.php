<?php

namespace App\Console\Commands;

use App\Services\WishlistService;
use Illuminate\Console\Command;

class CheckWishlistPriceChanges extends Command
{
    protected $signature = 'wishlist:check-prices';
    protected $description = 'فحص تغيرات أسعار وتوفر منتجات قائمة الرغبات وإرسال الإشعارات';

    public function handle(WishlistService $wishlistService): int
    {
        $this->info('بدء فحص تغيرات قائمة الرغبات...');
        $wishlistService->checkPriceAndAvailabilityChanges();
        $this->info('اكتمل الفحص.');
        return self::SUCCESS;
    }
}