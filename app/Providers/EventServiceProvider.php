<?php

namespace App\Providers;

use App\Events\Delivery\DeliveryTaskAccepted;
use App\Events\Delivery\DeliveryTaskAssigned;
use App\Events\Delivery\DeliveryTaskCreated;
use App\Events\Delivery\DeliveryTaskDelivered;
use App\Events\Delivery\DeliveryTaskFailed;
use App\Events\Delivery\DeliveryTaskRtoInitiated;
use App\Events\Delivery\DeliveryTaskStatusChanged;

use App\Events\FeaturedItemExpired;
use App\Events\PaymentCompleted;
use App\Events\PaymentFailed;
use App\Events\ReviewCreated;
use App\Events\ReviewReplyAdded;
use App\Events\ShipmentCreated;
use App\Events\ShipmentDelivered;
use App\Events\ShipmentStatusChanged;

use App\Listeners\Delivery\CreditCommissionOnDelivered;
use App\Listeners\Delivery\LogDeliveryTaskEvents;
use App\Listeners\Delivery\NotifyAgentOnTaskAssigned;
use App\Listeners\Delivery\NotifyAvailableAgentsOnCreated;
use App\Listeners\Delivery\NotifyBranchOnStatusChange;
use App\Listeners\Delivery\NotifyBranchOnTaskCreated;
use App\Listeners\Delivery\NotifyCustomerOnStatusChange;
use App\Listeners\Delivery\NotifyOnTaskAccepted;
use App\Listeners\Delivery\ProcessRtoOnInitiated;
use App\Listeners\Delivery\SyncSubOrderOnDelivery;
use App\Listeners\Delivery\UpdateAgentStatsOnDelivery;

use App\Listeners\NotifyBranchAboutExpiredFeature;
use App\Listeners\SendPaymentNotification;
use App\Listeners\SendReviewNotifications;
use App\Listeners\ShipmentInventoryListener;
use App\Listeners\ShipmentNotificationListener;
use App\Listeners\ShipmentPaymentListener;
use App\Listeners\UpdateProductRatingSummary;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
  /**
 * ✅ علم لمنع التسجيل المزدوج
 */
    /**
     * ⚠️ لا تُسجّل Observers هنا — مُسجَّلة في AppServiceProvider
     *    لتجنب التسجيل المزدوج.
     */

    /**
     * قائمة الأحداث والمستمعين.
     */
     /**
 * ✅ Guard ضد التسجيل المزدوج.
 *
 * Laravel قد يستدعي register() مرتين — نمنع تسجيل الـ listeners أكثر من مرة.
 */
protected static bool $listenersRegistered = false;

public function register(): void
{
    // ⚠️ الفحص قبل parent::register()
    if (self::$listenersRegistered) {
        \Log::warning('⚠️ EventServiceProvider::register() SKIPPED — already registered');
        return;
    }

    self::$listenersRegistered = true;

    parent::register();

    \Log::info('✅ EventServiceProvider::register() executed ONCE', [
        'events_count' => count($this->listen),
    ]);
}
    protected $listen = [

        // ═══════════════════════════════════════════════════════════════
        // Payment Events
        // ═══════════════════════════════════════════════════════════════
        PaymentCompleted::class => [
            SendPaymentNotification::class,
        ],

        PaymentFailed::class => [
            SendPaymentNotification::class,
        ],

        // ═══════════════════════════════════════════════════════════════
        // Shipment Events (Stage 17)
        // ═══════════════════════════════════════════════════════════════
        ShipmentCreated::class => [
            ShipmentNotificationListener::class,
        ],

        ShipmentStatusChanged::class => [
            ShipmentNotificationListener::class,
            ShipmentInventoryListener::class,
        ],

        ShipmentDelivered::class => [
            ShipmentNotificationListener::class,
            ShipmentPaymentListener::class,
        ],

        // ═══════════════════════════════════════════════════════════════
        // Review Events
        // ═══════════════════════════════════════════════════════════════
        ReviewCreated::class => [
            SendReviewNotifications::class,
            UpdateProductRatingSummary::class,
        ],

        ReviewReplyAdded::class => [
            SendReviewNotifications::class,
        ],

        // ═══════════════════════════════════════════════════════════════
        // Featured Events
        // ═══════════════════════════════════════════════════════════════
        FeaturedItemExpired::class => [
            NotifyBranchAboutExpiredFeature::class,
        ],

        // ═══════════════════════════════════════════════════════════════
        // Stage 18 — Delivery Events
        // ═══════════════════════════════════════════════════════════════

        /**
         * إنشاء مهمة جديدة.
         */
        DeliveryTaskCreated::class => [
            NotifyAvailableAgentsOnCreated::class,
            NotifyBranchOnTaskCreated::class,
            LogDeliveryTaskEvents::class,
        ],

        /**
         * إسناد المهمة لمندوب.
         */
        DeliveryTaskAssigned::class => [
            NotifyAgentOnTaskAssigned::class,
            LogDeliveryTaskEvents::class,
        ],

        /**
         * قبول المهمة من المندوب.
         */
        DeliveryTaskAccepted::class => [
            NotifyOnTaskAccepted::class,
            LogDeliveryTaskEvents::class,
        ],

        /**
         * ⚠️ المصدر الوحيد لإشعارات الحالة.
         *    كل تغيير حالة → إشعار للعميل + الفرع.
         */
        DeliveryTaskStatusChanged::class => [
            NotifyCustomerOnStatusChange::class,
            NotifyBranchOnStatusChange::class,
            LogDeliveryTaskEvents::class,
        ],

        /**
         * تسليم المهمة.
         *
         * ملاحظة: لا تضع NotifyCustomerOnTaskDelivered أو NotifyBranchOnDelivered
         *         لأن NotifyCustomerOnStatusChange + NotifyBranchOnStatusChange
         *         يتولّيان الإشعارات لمنع التكرار.
         */
        DeliveryTaskDelivered::class => [
            SyncSubOrderOnDelivery::class,
            CreditCommissionOnDelivered::class,
            LogDeliveryTaskEvents::class,
            UpdateAgentStatsOnDelivery::class,   // ✅ محدّث إحصائيات المندوب
        ],

        /**
         * فشل المهمة.
         */
        DeliveryTaskFailed::class => [
            LogDeliveryTaskEvents::class,
        ],

        /**
         * بدء RTO.
         */
        DeliveryTaskRtoInitiated::class => [
            ProcessRtoOnInitiated::class,
            LogDeliveryTaskEvents::class,
        ],
    ];

    /**
 * ✅ Guard ضد التسجيل المزدوج.
 *
 * يمنع تسجيل الـ listeners مرتين — إذا استُدعيت مرة أخرى، تتجاهل.
 */
/**
 * ✅ Guard ضد التسجيل المزدوج.
 *
 * Laravel يستدعي boot() مرتين لأسباب مختلفة (auto-discovery + explicit registration)
 * → هذا Guard يمنع التسجيل الثاني.
 */
public function boot(): void
{
    parent::boot();
}

    /**
     * تعطيل Event Discovery — نُسجّل يدوياً.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}