<?php
namespace App\Services;

use App\Enums\ReturnStatus;
use App\Enums\ReturnType;
use App\Enums\BranchDecision;
use App\Exceptions\ReturnException;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnActivityLog;
use App\Models\ReturnReason;
use App\Models\ReturnRequest;
use App\Models\SubOrder;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Customer;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\CommissionEngine; 


class ReturnService
{
    /**
     * إنشاء طلب إرجاع جديد.
     */
   public function create(
    Order $order,
    OrderItem $orderItem,
    array $data,
    Customer $customer
): ReturnRequest {
    // ═══ التحققات الأساسية ═══
    if ($orderItem->order_id !== $order->id) {
        throw ReturnException::notEligible();
    }
    if ($order->status !== 'delivered') {
        throw ReturnException::notEligible();
    }
    if (!$orderItem->subOrder || !$orderItem->subOrder->delivered_at) {
        throw ReturnException::notEligible();
    }
    if (in_array($orderItem->product->product_type, ['digital', 'service'])) {
        throw ReturnException::digitalProduct();
    }

    // ✅ منع التكرار
    $exists = ReturnRequest::where('order_item_id', $orderItem->id)
        ->whereNotIn('status', [
            ReturnStatus::CANCELLED->value,
            ReturnStatus::REJECTED->value,
        ])
        ->exists();

    if ($exists) {
        throw ReturnException::alreadyExists();
    }

    // ✅ التحقق من الكمية
    $quantity = (int) ($data['quantity'] ?? 1);
    if ($quantity < 1 || $quantity > $orderItem->quantity) {
        throw ReturnException::invalidQuantity();
    }

    // ✅ التحقق من السبب
    $reason = ReturnReason::findOrFail($data['return_reason_id']);
    $this->validateReturnWindow($orderItem, $reason);

    if ($reason->requires_images && empty($data['images'])) {
        throw ReturnException::imagesRequired();
    }
// ═══ طريقة الاسترداد ═══
$refundMethod = $data['refund_method'] ?? 'original';

// ✅ نسمح بجميع الحالات بما فيها COD + same method
// (المعالجة الفعلية تتم لاحقاً في createRefundTransaction)
// في حالة COD + original → لا يوجد تحويل مال، يُسجَّل فقط

    // ═══ معالجة الاستبدال ═══
    $replacementVariantId    = null;
    $replacementPriceDiff    = 0;
    $priceDifferenceAction   = 'none';

    $requestType = $data['request_type'] ?? 'return';

    if ($requestType === 'replacement') {
        if (empty($data['replacement_variant_id'])) {
            throw new \Exception('يجب اختيار المنتج البديل');
        }

        $replacementVariant = \App\Models\ProductVariant::with('product')
            ->findOrFail($data['replacement_variant_id']);

        // ✅ التحققات
        if (!$replacementVariant->is_active) {
            throw new \Exception('المنتج البديل غير نشط');
        }
        if ($replacementVariant->product->branch_id !== $orderItem->subOrder->branch_id) {
            throw new \Exception('المنتج البديل يجب أن يكون من نفس الفرع');
        }
        if ($replacementVariant->quantity < $quantity) {
            throw new \Exception(
                "الكمية المتوفرة من البديل: {$replacementVariant->quantity}"
            );
        }

        $replacementVariantId  = $replacementVariant->id;
        $replacementPriceDiff  = ($replacementVariant->price - $orderItem->unit_price) * $quantity;
        $priceDifferenceAction = $replacementPriceDiff > 0
            ? 'charge'
            : ($replacementPriceDiff < 0 ? 'refund' : 'none');
    }

    // ═══ حساب الاسترداد ═══
    $refund    = $this->calculateRefund($orderItem, $reason, $quantity);
    $returnFee = $this->calculateReturnFee($reason, $orderItem);

    // ═══ إنشاء الطلب ═══
    return DB::transaction(function () use (
        $order, $orderItem, $data, $customer, $reason, $refund, $quantity,
        $refundMethod, $returnFee, $requestType, $replacementVariantId,
        $replacementPriceDiff, $priceDifferenceAction
    ) {
        $returnRequest = ReturnRequest::create([
            'return_number'                  => $this->generateReturnNumber(),
            'order_id'                       => $order->id,
            'sub_order_id'                   => $orderItem->sub_order_id,
            'order_item_id'                  => $orderItem->id,
            'customer_id'                    => $customer->id,
            'branch_id'                      => $orderItem->subOrder->branch_id,
            'product_id'                     => $orderItem->product_id,
            'request_type'                   => $requestType,
            'return_reason_id'               => $reason->id,
            'return_reason_text'             => $data['return_reason_text'] ?? null,
            'description'                    => $data['description'] ?? null,
            'quantity'                       => $quantity,
            'images'                         => $data['images'] ?? null,
            'status'                         => ReturnStatus::PENDING_REVIEW->value,
            'branch_decision'                => BranchDecision::PENDING->value,
            'refund_method'                  => $refundMethod,
            'refund_amount'                  => max(0, $refund['total'] - $returnFee),
            'product_refund'                 => $refund['product'],
            'tax_refund'                     => $refund['tax'],
            'shipping_refund'                => $refund['shipping'],
            'replacement_variant_id'         => $replacementVariantId,
            'replacement_price_difference'   => $replacementPriceDiff,
            'price_difference_action'        => $priceDifferenceAction,
            'branch_response_deadline'       => now()->addHours(48),
        ]);

        $this->logActivity(
            $returnRequest,
            'created',
            null,
            ReturnStatus::PENDING_REVIEW->value
        );

        try {
            if (class_exists(\App\Notifications\ReturnRequestCreated::class)) {
                $returnRequest->branch->user->notify(
                    new \App\Notifications\ReturnRequestCreated($returnRequest)
                );
            }
        } catch (\Throwable $e) {
            \Log::warning("فشل إشعار الفرع: {$e->getMessage()}");
        }

        return $returnRequest;
    });
}

    /**
     * موافقة الفرع على الإرجاع.
     */
    /**
 * ✅ موافقة الفرع على طلب الإرجاع/الاستبدال
 *
 * المنهجية:
 * 1) التحقق من الحالة
 * 2) تحديث SubOrder + ReturnRequest داخل Transaction
 * 3) معالجة تكاليف شحن الإرجاع (branch/customer/platform)
 * 4) إنشاء بوليصة إرجاع (اختياري)
 * 5) تسجيل النشاط + إشعار العميل
 */
public function branchApprove(ReturnRequest $returnRequest, array $data = []): ReturnRequest
{
    // ═══════════════════════════════════════════════════════════
    // 1) التحقق من الحالة
    // ═══════════════════════════════════════════════════════════
    if ($returnRequest->status !== ReturnStatus::PENDING_REVIEW->value) {
        throw ReturnException::alreadyClosed();
    }

    Log::warning("🚨 ReturnService::branchApprove START", [
        'return_number' => $returnRequest->return_number,
        'return_id'     => $returnRequest->id,
        'request_type'  => $returnRequest->request_type,
        'refund_amount' => $returnRequest->refund_amount,
        'branch_id'     => $returnRequest->branch_id,
    ]);

    // ═══════════════════════════════════════════════════════════
    // 2) تحديث الطلب داخل Transaction
    // ═══════════════════════════════════════════════════════════
    DB::transaction(function () use ($returnRequest, $data) {

        // ═══════════════════════════════════════════════════════
        // ✅ فحص حالة COD + same method
        // ═══════════════════════════════════════════════════════
        $paymentMethod = $returnRequest->order->payment_method ?? null;
        $refundMethod  = $returnRequest->refund_method ?? 'original';

        $isCodSameMethod = $paymentMethod === 'cash_on_delivery'
            && in_array($refundMethod, ['original', 'same', null, ''], true);

        if ($isCodSameMethod) {
            // ✅ لا توجد تكلفة شحن إرجاع
            $returnShippingPaidBy = 'none';
            $returnShippingCost   = 0.0;

            Log::info("📦 [Return] COD + same method — لا تكلفة شحن", [
                'return_id' => $returnRequest->id,
            ]);
        } else {
            // ✅ الحالة الطبيعية
            $returnShippingPaidBy = $data['return_shipping_paid_by']
                ?? $returnRequest->reason->return_shipping_paid_by
                ?? 'branch';

            $returnShippingCost = (float) ($data['return_shipping_cost'] ?? 0);

            // ✅ إذا الفرع يتحمل التكلفة ولم تُحدَّد → احسب من الطلب
            if ($returnShippingPaidBy === 'branch' && $returnShippingCost <= 0) {
                $returnShippingCost = (float) ($returnRequest->subOrder->shipping_total ?? 0);
            }
        }

        // ═══════════════════════════════════════════════════════
        // ✅ تحديث ReturnRequest
        // ═══════════════════════════════════════════════════════
        $returnRequest->update([
            'status'                   => ReturnStatus::AWAITING_RETURN->value,
            'branch_decision'          => BranchDecision::APPROVED->value,
            'branch_decision_at'       => now(),
            'branch_notes'             => $data['notes'] ?? null,
            'return_shipping_cost'     => $returnShippingCost,
            'return_shipping_paid_by'  => $returnShippingPaidBy,
            'customer_return_deadline' => now()->addDays(7),
        ]);

        Log::warning("✅ تمت الموافقة على الإرجاع", [
            'return_number'    => $returnRequest->return_number,
            'shipping_cost'    => $returnShippingCost,
            'shipping_paid_by' => $returnShippingPaidBy,
            'is_cod_same'      => $isCodSameMethod,
        ]);
    });

    // ═══════════════════════════════════════════════════════════
    // 3) ✅ معالجة تكاليف شحن الإرجاع (خارج Transaction)
    // ═══════════════════════════════════════════════════════════
    try {
        $this->processReturnShippingCost($returnRequest->fresh());
    } catch (\Throwable $e) {
        Log::error("❌ فشل معالجة تكاليف شحن الإرجاع: {$e->getMessage()}", [
            'return_id' => $returnRequest->id,
            'trace'     => $e->getTraceAsString(),
        ]);
    }

    // ═══════════════════════════════════════════════════════════
    // 4) إنشاء بوليصة إرجاع (إن طلب الفرع ذلك)
    // ═══════════════════════════════════════════════════════════
    if (!empty($data['generate_return_label'])) {
        try {
            $this->generateReturnLabel($returnRequest->fresh());
            Log::warning("✅ تم إنشاء بوليصة الإرجاع");
        } catch (\Throwable $e) {
            Log::warning("⚠️ فشل إنشاء بوليصة الإرجاع: {$e->getMessage()}");
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 5) تسجيل النشاط
    // ═══════════════════════════════════════════════════════════
    $this->logActivity(
        $returnRequest,
        'branch_approved',
        null,
        ReturnStatus::AWAITING_RETURN->value
    );

    // ═══════════════════════════════════════════════════════════
    // 6) إشعار العميل
    // ═══════════════════════════════════════════════════════════
    try {
        $customerUser = $returnRequest->customer?->user;

        if ($customerUser && class_exists(\App\Notifications\ReturnApproved::class)) {
            $customerUser->notify(new \App\Notifications\ReturnApproved($returnRequest->fresh()));
            Log::warning("✅ تم إشعار العميل بالموافقة");
        }
    } catch (\Throwable $e) {
        Log::warning("⚠️ فشل إشعار العميل: {$e->getMessage()}");
    }

    Log::warning("🎉 ReturnService::branchApprove END", [
        'return_number' => $returnRequest->return_number,
    ]);

    return $returnRequest->fresh();
}

    /**
     * رفض الفرع للإرجاع.
     */
    public function branchReject(ReturnRequest $returnRequest, string $reason): ReturnRequest
    {
        if ($returnRequest->status !== ReturnStatus::PENDING_REVIEW->value) {
            throw ReturnException::alreadyClosed();
        }

        $returnRequest->update([
            'status' => ReturnStatus::REJECTED->value,
            'branch_decision' => BranchDecision::REJECTED->value,
            'branch_decision_at' => now(),
            'branch_decision_reason' => $reason,
        ]);

        $this->logActivity($returnRequest, 'branch_rejected', null, ReturnStatus::REJECTED->value, $reason);

        $returnRequest->customer->user->notify(new \App\Notifications\ReturnRejected($returnRequest));

        return $returnRequest;
    }

    /**
     * العميل يشحن المنتج المرتجع.
     */
    public function customerShip(ReturnRequest $returnRequest, array $data = []): ReturnRequest
    {
        if ($returnRequest->status !== ReturnStatus::AWAITING_RETURN->value) {
            throw ReturnException::alreadyClosed();
        }

        $returnRequest->update([
            'status' => ReturnStatus::ITEM_SHIPPED_BACK->value,
            'customer_shipped_at' => now(),
            'return_tracking_number' => $data['tracking_number'] ?? null,
            'return_carrier' => $data['carrier'] ?? null,
        ]);

        $this->logActivity($returnRequest, 'customer_shipped', null, ReturnStatus::ITEM_SHIPPED_BACK->value);

        $returnRequest->branch->user->notify(new \App\Notifications\ReturnShipped($returnRequest));

        return $returnRequest;
    }

    /**
     * الفرع يستلم المنتج المرتجع.
     */
    public function branchReceive(ReturnRequest $returnRequest): ReturnRequest
    {
        if (!in_array($returnRequest->status, [
            ReturnStatus::AWAITING_RETURN->value,
            ReturnStatus::ITEM_SHIPPED_BACK->value,
        ])) {
            throw ReturnException::alreadyClosed();
        }

        $returnRequest->update([
            'status' => ReturnStatus::INSPECTING->value,
            'branch_received_at' => now(),
        ]);

        $this->logActivity($returnRequest, 'branch_received', null, ReturnStatus::INSPECTING->value);

        return $returnRequest;
    }

    /**
     * فحص المنتج وتأكيد الحالة.
     */
   /**
 * ✅ فحص المنتج واتخاذ قرار — مع تسجيل حالة المنتج
 */
public function inspect(
    ReturnRequest $returnRequest,
    bool $approve,
    ?string $note = null,
    ?string $productCondition = null
): ReturnRequest {
    if ($returnRequest->status !== ReturnStatus::INSPECTING->value) {
        throw ReturnException::alreadyClosed();
    }

    return DB::transaction(function () use ($returnRequest, $approve, $note, $productCondition) {

        if ($approve) {
            // ✅ حدّث حالة المنتج
            $returnRequest->update([
                'product_condition' => $productCondition ?? 'good',
                'inspection_notes'  => $note,
            ]);

            // ✅ عالج حسب نوع الطلب
            if ($returnRequest->request_type === ReturnType::REPLACEMENT->value) {
                $result = $this->processReplacement($returnRequest->fresh());
            } else {
                $result = $this->processRefund($returnRequest->fresh());
            }

            return $result;
        }

        // ❌ فحص فشل — رفض
        $returnRequest->update([
            'status'            => ReturnStatus::REJECTED->value,
            'inspected_at'      => now(),
            'product_condition' => $productCondition ?? 'defective',
            'inspection_notes'  => $note,
            'branch_notes'      => $note ?? $returnRequest->branch_notes,
        ]);

        $this->logActivity(
            $returnRequest,
            'inspection_failed',
            ReturnStatus::INSPECTING->value,
            ReturnStatus::REJECTED->value,
            $note
        );

        try {
            if (class_exists(\App\Notifications\ReturnInspectionFailed::class)) {
                $returnRequest->customer->user->notify(
                    new \App\Notifications\ReturnInspectionFailed($returnRequest->fresh())
                );
            }
        } catch (\Throwable $e) {
            \Log::warning("فشل إشعار العميل: {$e->getMessage()}");
        }

        return $returnRequest->fresh();
    });
}
/**
 * ✅ معالجة الاسترداد المالي — مُصحّحة
 */
public function processRefund(ReturnRequest $returnRequest): ReturnRequest
{
    // ✅ Idempotency
    if (in_array($returnRequest->status, [
        ReturnStatus::REFUNDED->value,
        ReturnStatus::COMPLETED->value,
    ])) {
        return $returnRequest;
    }

    $subOrder = $returnRequest->subOrder;
    if (!$subOrder) {
        throw new \Exception("لا يوجد طلب فرعي لطلب الإرجاع #{$returnRequest->id}");
    }

    $refundAmount = (float) $returnRequest->refund_amount;

    // ═══════════════════════════════════════════════════════════
    // ✅ المرحلة 1: إنشاء معاملة الاسترداد (قد تحتاج API call)
    // خارج DB::transaction — لأن الفشل بعد API call = كارثة
    // ═══════════════════════════════════════════════════════════
    $transaction = $this->createRefundTransaction($returnRequest, $refundAmount);

    // ═══════════════════════════════════════════════════════════
    // ✅ المرحلة 2: DB updates (آمنة داخل Transaction)
    // ═══════════════════════════════════════════════════════════
    return DB::transaction(function () use ($returnRequest, $subOrder, $transaction, $refundAmount) {

        $returnRequest->update([
            'status'                => ReturnStatus::REFUNDED->value,
            'refunded_at'           => now(),
            'refund_transaction_id' => $transaction?->id,
            'completed_at'          => now(),
        ]);

        $this->handleInventoryAfterRefund($returnRequest);

        // ✅ عكس العمولة
        try {
            app(\App\Services\CommissionEngine::class)
                ->reversePartial($subOrder, $refundAmount);
        } catch (\Throwable $e) {
            \Log::error("فشل عكس العمولة: {$e->getMessage()}", [
                'sub_order_id' => $subOrder->id,
            ]);
            $returnRequest->update([
                'admin_notes' => ($returnRequest->admin_notes ?? '') .
                    "\n⚠️ فشل عكس العمولة: " . $e->getMessage(),
            ]);
        }

        $this->updateSubOrderAfterRefund($returnRequest, $subOrder);
        $returnRequest->orderItem->update(['status' => 'refunded']);

        $this->logActivity(
            $returnRequest,
            'refunded',
            null,
            ReturnStatus::REFUNDED->value,
            $transaction?->status === 'skipped'
                ? 'تم التسجيل بدون تحويل مالي'
                : 'تم الاسترداد بنجاح'
        );

        try {
            if (class_exists(\App\Notifications\ReturnRefunded::class)) {
                $returnRequest->customer->user->notify(
                    new \App\Notifications\ReturnRefunded($returnRequest->fresh())
                );
            }
        } catch (\Throwable $e) {
            \Log::warning("فشل إشعار العميل: {$e->getMessage()}");
        }

        try {
            app(\App\Services\OrderService::class)
                ->forceRecalculateOrderStatus($subOrder->order->fresh());
        } catch (\Throwable $e) {
            \Log::warning("فشل إعادة حساب حالة الطلب: {$e->getMessage()}");
        }

        return $returnRequest->fresh();
    });
}

    /**
     * معالجة الاستبدال.
     */
   /**
 * ✅ معالجة الاستبدال — مُصحّحة بالكامل
 */
public function processReplacement(ReturnRequest $returnRequest): ReturnRequest
{
    if ($returnRequest->request_type !== ReturnType::REPLACEMENT->value) {
        throw new \Exception('هذا ليس طلب استبدال');
    }

    // ✅ Idempotency
    if (in_array($returnRequest->status, [
        ReturnStatus::REPLACED->value,
        ReturnStatus::COMPLETED->value,
    ])) {
        return $returnRequest;
    }

    $replacementVariant = $returnRequest->replacementVariant;

    if (!$replacementVariant) {
        \Log::warning("لا يوجد بديل — تحويل إلى استرداد", [
            'return_id' => $returnRequest->id,
        ]);

        $returnRequest->update([
            'request_type' => ReturnType::RETURN->value,
            'branch_notes' => 'لم يتم تحديد البديل — تحويل تلقائي إلى استرداد',
        ]);

        return $this->processRefund($returnRequest->fresh());
    }

    if ($replacementVariant->quantity < $returnRequest->quantity) {
        \Log::warning("البديل غير متوفر — تحويل إلى استرداد", [
            'return_id' => $returnRequest->id,
        ]);

        $returnRequest->update([
            'request_type' => ReturnType::RETURN->value,
            'status'       => ReturnStatus::INSPECTING->value,
            'branch_notes' => "المنتج البديل غير متوفر — تحويل إلى استرداد",
        ]);

        return $this->processRefund($returnRequest->fresh());
    }

    return DB::transaction(function () use ($returnRequest, $replacementVariant) {

        $orderItem = $returnRequest->orderItem;
        $subOrder  = $returnRequest->subOrder;
        $quantity  = $returnRequest->quantity;

        // ═══════════════════════════════════════════════════════════
        // 1) إعادة المنتج الأصلي للمخزون
        // ═══════════════════════════════════════════════════════════
        $this->restock($returnRequest, 'return');

        // ═══════════════════════════════════════════════════════════
        // 2) خصم البديل من المخزون + تسجيل حركة
        // ═══════════════════════════════════════════════════════════
        $replacementVariant->decrement('quantity', $quantity);

        $replacementInventory = $replacementVariant->inventory()->first();

        if ($replacementInventory) {
            $qtyBefore = $replacementInventory->quantity + $quantity;
            $replacementInventory->decrement('quantity', $quantity);

            \App\Models\InventoryTransaction::create([
                'inventory_id'    => $replacementInventory->id,
                'type'            => 'stock_out',
                'quantity'        => $quantity,
                'quantity_before' => $qtyBefore,
                'quantity_after'  => $replacementInventory->quantity,
                'reference_type'  => 'return_replacement',
                'reference_id'    => $returnRequest->id,
                'notes'           => "استبدال — {$returnRequest->return_number}",
                'performed_by'    => auth()->id(),
            ]);
        }

        // ═══════════════════════════════════════════════════════════
        // 3) ✅ معالجة فرق السعر (بين العميل والفرع)
        // ═══════════════════════════════════════════════════════════
     // ═══════════════════════════════════════════════════════════
// 3) ✅ معالجة فرق السعر (مع فحص COD + same)
// ═══════════════════════════════════════════════════════════
try {
    $this->handleReplacementPriceDifference($returnRequest, $replacementVariant);
} catch (\Throwable $e) {
    \Log::error("فشل معالجة فرق السعر", [
        'return_id' => $returnRequest->id,
        'error'     => $e->getMessage(),
        'trace'     => $e->getTraceAsString(),
    ]);
    // لا توقف العملية — سجّل وتابع
}

        // ═══════════════════════════════════════════════════════════
        // 4) ✅ معالجة فرق العمولة (بين المنصة والفرع)
        // ═══════════════════════════════════════════════════════════
        $this->handleReplacementCommissionDifference($returnRequest, $replacementVariant);

        // ═══════════════════════════════════════════════════════════
        // 5) تحديث حالة المرتجع
        // ═══════════════════════════════════════════════════════════
        $returnRequest->update([
            'status'       => ReturnStatus::REPLACED->value,
            'inspected_at' => now(),
            'completed_at' => now(),
        ]);

        // ═══════════════════════════════════════════════════════════
        // 6) تحديث OrderItem
        // ═══════════════════════════════════════════════════════════
        $orderItem->update(['status' => 'replaced']);

        // ═══════════════════════════════════════════════════════════
        // 7) تسجيل النشاط + إشعار العميل
        // ═══════════════════════════════════════════════════════════
        $replacementName = $replacementVariant->product->name ?? 'منتج جديد';
        if ($replacementVariant->optionValues->isNotEmpty()) {
            $replacementName .= ' (' . $replacementVariant->optionValues->pluck('value')->implode(' / ') . ')';
        }

        $this->logActivity(
            $returnRequest,
            'replaced',
            null,
            ReturnStatus::REPLACED->value,
            "تم استبدال {$orderItem->product_name} بـ {$replacementName}"
        );

        try {
            if (class_exists(\App\Notifications\ReturnReplaced::class)) {
                $returnRequest->customer->user->notify(
                    new \App\Notifications\ReturnReplaced($returnRequest->fresh())
                );
            }
        } catch (\Throwable $e) {
            \Log::warning("فشل إشعار العميل: {$e->getMessage()}");
        }

        // ═══════════════════════════════════════════════════════════
        // 8) إعادة حساب حالة الطلب الرئيسي
        // ═══════════════════════════════════════════════════════════
        try {
            app(\App\Services\OrderService::class)
                ->forceRecalculateOrderStatus($subOrder->order->fresh());
        } catch (\Throwable $e) {
            \Log::warning("فشل إعادة حساب حالة الطلب: {$e->getMessage()}");
        }

        return $returnRequest->fresh();
    });
}
/**
 * ✅ معالجة فرق السعر بين المنتج المرتجع والبديل
 *
 * - البديل أغلى  → خصم من محفظة العميل → إضافة لـ محفظة الفرع
 * - البديل أرخص → خصم من محفظة الفرع → إضافة لـ محفظة العميل
 * - متساويان    → لا شيء
 */
/**
 * ✅ معالجة فرق السعر في الاستبدال
 *
 * المنطق:
 * ┌──────────────────────────┬────────────────┬──────────────────────┐
 * │ payment_method            │ refund_method  │ السلوك               │
 * ├──────────────────────────┼────────────────┼──────────────────────┤
 * │ cash_on_delivery          │ original       │ ⛔ تخطي              │
 * │ cash_on_delivery          │ wallet         │ ✅ فرع ↔ عميل       │
 * │ cash_on_delivery          │ bank_transfer  │ ✅ فرع ↔ عميل       │
 * │ wallet                    │ original       │ ✅ فرع ↔ عميل       │
 * │ wallet                    │ wallet         │ ✅ فرع ↔ عميل       │
 * │ card/moyasar/hyperpay     │ original       │ ✅ فرع ↔ عميل       │
 * │ card/moyasar/hyperpay     │ wallet         │ ✅ فرع ↔ عميل       │
 * └──────────────────────────┴────────────────┴──────────────────────┘
 */
protected function handleReplacementPriceDifference(
    ReturnRequest $returnRequest,
    \App\Models\ProductVariant $replacementVariant
): void {
    $orderItem = $returnRequest->orderItem;
    $quantity  = $returnRequest->quantity;

    // ✅ حساب الفرق
    $priceDifference = round(
        ((float) $replacementVariant->price - (float) $orderItem->unit_price) * $quantity,
        2
    );

    // ✅ فحص: هل نتخطى؟
    $skipCheck = $this->shouldSkipReplacementPriceDifference($returnRequest);

    if ($skipCheck['skip']) {
        \Log::warning("💱 [استبدال] تخطي فرق السعر", [
            'return_id'       => $returnRequest->id,
            'return_number'   => $returnRequest->return_number,
            'payment_method'  => $returnRequest->order->payment_method,
            'refund_method'   => $returnRequest->refund_method,
            'reason'          => $skipCheck['reason'],
            'would_be_diff'   => $priceDifference,
        ]);

        // ✅ حفظ البيان للتوثيق (بدون تطبيق فعلي)
        $returnRequest->update([
            'replacement_price_difference' => $priceDifference,
            'price_difference_action'      => 'skipped_cod_same_method',
        ]);

        return;
    }

    // ✅ إذا لا يوجد فرق — لا شيء
    if (abs($priceDifference) < 0.01) {
        \Log::info("💱 استبدال بدون فرق سعر", [
            'return_id' => $returnRequest->id,
        ]);

        $returnRequest->update([
            'replacement_price_difference' => 0,
            'price_difference_action'      => 'none',
        ]);

        return;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ تطبيق فرق السعر (المسار العادي)
    // ═══════════════════════════════════════════════════════════

    $customerUser = $returnRequest->customer->user;
    $branchUser   = $returnRequest->branch->user;

    if (!$customerUser || !$branchUser) {
        throw new \Exception('بيانات العميل أو الفرع غير مكتملة');
    }

    /** @var \App\Services\WalletService $walletService */
    $walletService = app(\App\Services\WalletService::class);

    $customerWallet = $customerUser->wallet
        ?? $walletService->createWallet($customerUser);

    $branchWallet = $branchUser->wallet
        ?? $walletService->createWallet($branchUser);

    $amountAbs = abs($priceDifference);

    if ($priceDifference > 0) {
        // ═══════════════════════════════════════════════════════
        // ✅ البديل أغلى → العميل يدفع للفرع
        // ═══════════════════════════════════════════════════════
        $walletService->transferWithNegative(
            $customerWallet,
            $branchWallet,
            $amountAbs,
            'replacement_payment',
            'replacement_credit',
            [
                'reference_type'   => 'return_replacement',
                'reference_id'     => $returnRequest->id,
                'description_from' => "دفع فرق استبدال — {$returnRequest->return_number}",
                'description_to'   => "استلام فرق استبدال — {$returnRequest->return_number}",
            ]
        );

        \Log::info("💱 استبدال: العميل دفع فرق السعر للفرع", [
            'return_id' => $returnRequest->id,
            'amount'    => $amountAbs,
        ]);

    } else {
        // ═══════════════════════════════════════════════════════
        // ✅ المنتج المرتجع أغلى → الفرع يدفع للعميل
        // ═══════════════════════════════════════════════════════
        $walletService->transferWithNegative(
            $branchWallet,
            $customerWallet,
            $amountAbs,
            'replacement_payment',
            'replacement_refund',
            [
                'reference_type'   => 'return_replacement',
                'reference_id'     => $returnRequest->id,
                'description_from' => "دفع فرق استبدال للعميل — {$returnRequest->return_number}",
                'description_to'   => "استرداد فرق استبدال — {$returnRequest->return_number}",
            ]
        );

        \Log::info("💱 استبدال: الفرع دفع فرق السعر للعميل", [
            'return_id' => $returnRequest->id,
            'amount'    => $amountAbs,
        ]);
    }

    // ✅ تحديث ReturnRequest
    $returnRequest->update([
        'replacement_price_difference' => $priceDifference,
        'price_difference_action'      => $priceDifference > 0
            ? 'customer_paid'
            : 'branch_paid',
    ]);
}
/**
 * ✅ معالجة فرق العمولة بين المنصة والفرع
 *
 * - عمولة المنتج المرتجع أكبر  → المنصة ترجع الفرق للفرع
 * - عمولة البديل أكبر          → الفرع يدفع الفرق للمنصة
 * - متساويتان                  → لا شيء
 */
/**
 * ✅ معالجة فرق العمولة — يُطبَّق دائماً
 *
 * الفرق في العمولة يعتمد على السعر الفعلي للبديل وليس على فرق السعر المُطبَّق.
 * حتى لو تخطّينا فرق السعر (COD + same)، العمولة يجب أن تُصحَّح.
 *
 * المنطق:
 *   original_commission    = original_price × rate
 *   replacement_commission = replacement_price × rate
 *   difference = original - replacement
 *     ├─ موجب → المنصة ترجع الفرق للفرع
 *     └─ سالب → الفرع يدفع الفرق للمنصة
 */
protected function handleReplacementCommissionDifference(
    ReturnRequest $returnRequest,
    \App\Models\ProductVariant $replacementVariant
): void {
    $orderItem = $returnRequest->orderItem;
    $subOrder  = $returnRequest->subOrder;
    $quantity  = $returnRequest->quantity;

    // ✅ نسبة العمولة
    $commissionRate = (float) ($subOrder->commission_rate ?? 0);

    if ($commissionRate <= 0) {
        \Log::info("💼 [استبدال] بدون عمولة", [
            'return_id' => $returnRequest->id,
        ]);
        return;
    }

    // ✅ المبالغ الأساسية
    $originalBase    = round((float) $orderItem->unit_price * $quantity, 2);
    $replacementBase = round((float) $replacementVariant->price * $quantity, 2);

    // ✅ العمولات
    $originalCommission    = round($originalBase * ($commissionRate / 100), 2);
    $replacementCommission = round($replacementBase * ($commissionRate / 100), 2);

    // ✅ الفرق (موجب = المنصة أخذت أكثر → ترجع للفرع)
    $commissionDifference = round($originalCommission - $replacementCommission, 2);

    if (abs($commissionDifference) < 0.01) {
        \Log::info("💼 [استبدال] بدون فرق عمولة", [
            'return_id'  => $returnRequest->id,
            'commission' => $originalCommission,
        ]);
        return;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ جلب المحافظ
    // ═══════════════════════════════════════════════════════════
    /** @var \App\Services\WalletService $walletService */
    $walletService = app(\App\Services\WalletService::class);

    $branchUser = $returnRequest->branch->user;
    if (!$branchUser) {
        throw new \Exception('مستخدم الفرع غير موجود');
    }

    $branchWallet = $branchUser->wallet
        ?? $walletService->createWallet($branchUser);

    // ✅ محفظة المنصة (super_admin)
    $platformUser = \App\Models\User::where('user_type', 'super_admin')->first();
    if (!$platformUser) {
        throw new \Exception('لا يوجد super_admin — يجب إنشاء حساب الأدمن أولاً');
    }

    $platformWallet = $walletService->createWallet($platformUser);

    $amountAbs = abs($commissionDifference);

    if ($commissionDifference > 0) {
        // ═══════════════════════════════════════════════════════
        // ✅ عمولة المنتج المرتجع أكبر → المنصة ترجع للفرع
        // ═══════════════════════════════════════════════════════
        $walletService->transferWithNegative(
            $platformWallet,
            $branchWallet,
            $amountAbs,
            'commission_adjustment',
            'commission_adjustment',
            [
                'reference_type'   => 'return_replacement_commission',
                'reference_id'     => $returnRequest->id,
                'description_from' => "تسوية عمولة (استبدال) — {$returnRequest->return_number}",
                'description_to'   => "استرداد فرق عمولة (استبدال) — {$returnRequest->return_number}",
            ]
        );

        \Log::info("💼 [استبدال] المنصة أعادت فرق العمولة للفرع", [
            'return_id'              => $returnRequest->id,
            'commission_original'    => $originalCommission,
            'commission_new'         => $replacementCommission,
            'difference'             => $amountAbs,
            'direction'              => 'platform → branch',
            'payment_method'         => $returnRequest->order->payment_method,
            'refund_method'          => $returnRequest->refund_method,
        ]);

    } else {
        // ═══════════════════════════════════════════════════════
        // ✅ عمولة البديل أكبر → الفرع يدفع للمنصة
        // ═══════════════════════════════════════════════════════
        $walletService->transferWithNegative(
            $branchWallet,
            $platformWallet,
            $amountAbs,
            'commission_adjustment',
            'commission_adjustment',
            [
                'reference_type'   => 'return_replacement_commission',
                'reference_id'     => $returnRequest->id,
                'description_from' => "دفع فرق عمولة (استبدال) — {$returnRequest->return_number}",
                'description_to'   => "استلام فرق عمولة (استبدال) — {$returnRequest->return_number}",
            ]
        );

        \Log::info("💼 [استبدال] الفرع دفع فرق العمولة للمنصة", [
            'return_id'              => $returnRequest->id,
            'commission_original'    => $originalCommission,
            'commission_new'         => $replacementCommission,
            'difference'             => $amountAbs,
            'direction'              => 'branch → platform',
            'payment_method'         => $returnRequest->order->payment_method,
            'refund_method'          => $returnRequest->refund_method,
        ]);
    }
}/**
 * ✅ هل يجب تخطي فرق السعر في الاستبدال؟
 *
 * الحالات المُتخطَّاة:
 * - COD + نفس طريقة الدفع → لا مال حقيقي لتحويله
 *
 * @return array{skip: bool, reason: ?string}
 */
protected function shouldSkipReplacementPriceDifference(ReturnRequest $returnRequest): array
{
    $order = $returnRequest->order;
    if (!$order) {
        return ['skip' => false, 'reason' => null];
    }

    $paymentMethod = $order->payment_method;
    $refundMethod = $returnRequest->refund_method ?? 'original';

    // ✅ الحالة الوحيدة: COD + نفس الطريقة
    $isCod = $paymentMethod === 'cash_on_delivery';

    $isSameMethod = in_array($refundMethod, [
        'original',   // "نفس طريقة الدفع"
        'same',
        null,
        '',
    ], true);

    if ($isCod && $isSameMethod) {
        return [
            'skip' => true,
            'reason' => 'cod_same_method',
        ];
    }

    return ['skip' => false, 'reason' => null];
}
    /**
     * إلغاء الطلب من العميل.
     */
    public function cancel(ReturnRequest $returnRequest): ReturnRequest
    {
        if (in_array($returnRequest->status, [
            ReturnStatus::COMPLETED->value,
            ReturnStatus::REFUNDED->value,
            ReturnStatus::REPLACED->value,
        ])) {
            throw ReturnException::alreadyClosed();
        }

        $returnRequest->update([
            'status' => ReturnStatus::CANCELLED->value,
            'cancelled_at' => now(),
        ]);

        $this->logActivity($returnRequest, 'cancelled', null, ReturnStatus::CANCELLED->value);

        return $returnRequest;
    }

    /**
     * تصعيد الطلب للمشرف.
     */
    public function escalate(ReturnRequest $returnRequest, string $reason): ReturnRequest
    {
        if ($returnRequest->status !== ReturnStatus::REJECTED->value) {
            throw new \Exception('لا يمكن تصعيد طلب غير مرفوض.');
        }

        $returnRequest->update([
            'status' => ReturnStatus::ESCALATED->value,
            'escalated_at' => now(),
            'escalated_reason' => $reason,
        ]);

        $this->logActivity($returnRequest, 'escalated', null, ReturnStatus::ESCALATED->value, $reason);

        return $returnRequest;
    }

    /**
     * قرار المشرف النهائي.
     */
    public function adminDecision(ReturnRequest $returnRequest, string $decision, ?string $note = null): ReturnRequest
    {
        if ($returnRequest->status !== ReturnStatus::ESCALATED->value) {
            throw ReturnException::alreadyClosed();
        }

        return DB::transaction(function () use ($returnRequest, $decision, $note) {
            if ($decision === 'approve') {
                $returnRequest->update([
                    'status' => ReturnStatus::AWAITING_RETURN->value,
                    'admin_decision' => $note ?? 'تمت الموافقة إدارياً',
                    'admin_decision_at' => now(),
                    'branch_decision' => BranchDecision::APPROVED->value,
                    'branch_response_deadline' => null,
                    'customer_return_deadline' => now()->addDays(7),
                ]);

                $this->logActivity($returnRequest, 'admin_approved', null, ReturnStatus::AWAITING_RETURN->value, $note);
            } else {
                $returnRequest->update([
                    'status' => ReturnStatus::REJECTED->value,
                    'admin_decision' => $note ?? 'تم الرفض إدارياً',
                    'admin_decision_at' => now(),
                    'branch_decision' => BranchDecision::REJECTED->value,
                    'completed_at' => now(),
                ]);

                $this->logActivity($returnRequest, 'admin_rejected', null, ReturnStatus::REJECTED->value, $note);
            }

            $returnRequest->customer->user->notify(new \App\Notifications\ReturnAdminDecision($returnRequest));

            return $returnRequest;
        });
    }

    /**
     * فرض استرداد إلزامي من المشرف.
     */
    public function forceRefund(ReturnRequest $returnRequest, ?string $note = null): ReturnRequest
    {
        if (in_array($returnRequest->status, [
            ReturnStatus::COMPLETED->value,
            ReturnStatus::REFUNDED->value,
        ])) {
            throw ReturnException::alreadyClosed();
        }

        $returnRequest->update([
            'admin_decision' => $note ?? 'فرض استرداد إلزامي من المشرف',
            'admin_decision_at' => now(),
        ]);

        return $this->processRefund($returnRequest);
    }

   /**
 * ✅ إنشاء معاملة استرداد — يدعم 4 حالات
 *
 *  - wallet:        إضافة مباشرة لرصيد العميل
 *  - original:      استرداد من البوابة (بطاقة)
 *  - bank_transfer: إنشاء طلب تحويل بنكي
 *  - no_refund:     لا استرداد مالي (يُسجَّل فقط)
 *
 * @return Transaction|null null عند no_refund
 */
/**
 * ✅ إنشاء معاملة الاسترداد — يدعم 4 حالات:
 *  - wallet:        إيداع في محفظة العميل
 *  - original:      استرداد من البوابة
 *  - bank_transfer: إنشاء طلب تحويل بنكي
 *  - no_refund:     لا استرداد مالي — Transaction للتوثيق فقط
 *
 * @return Transaction|null
 */
private function createRefundTransaction(ReturnRequest $returnRequest, float $amount): ?Transaction
{
    try {
        $customer = $returnRequest->customer;
        $customerUser = $customer?->user;

        if (!$customerUser) {
            Log::error("❌ [Refund] لا يوجد مستخدم للعميل", [
                'return_id' => $returnRequest->id,
                'customer_id' => $returnRequest->customer_id,
            ]);
            return null;
        }

        // ═══════════════════════════════════════════════════════════
        // 1) جلب المعاملة الأصلية
        // ═══════════════════════════════════════════════════════════
        $originalPayment = \App\Models\Transaction::where('order_id', $returnRequest->order_id)
            ->where('type', 'payment')
            ->where('status', 'completed')
            ->latest()
            ->first();

        // ═══════════════════════════════════════════════════════════
        // 2) تحديد الطريقة الفعلية
        // ═══════════════════════════════════════════════════════════
        $method = $this->resolveActualRefundMethod(
            $returnRequest->refund_method ?? 'original',
            $originalPayment
        );

        Log::warning('💰 createRefundTransaction', [
            'return_number'    => $returnRequest->return_number,
            'amount'           => $amount,
            'requested_method' => $returnRequest->refund_method,
            'actual_method'    => $method,
            'original_payment' => $originalPayment?->payment_method,
        ]);

        // ═══════════════════════════════════════════════════════════
        // 3) ✅ Idempotency — هل تمت معالجة الاسترداد مسبقاً؟
        // ═══════════════════════════════════════════════════════════
        $idempotencyKey = 'RETURN-REFUND-' . $returnRequest->id;

        $existing = \App\Models\Transaction::where('idempotency_key', $idempotencyKey)->first();

        if ($existing) {
            Log::info("⏭️ [Refund] استرداد مُعالج مسبقاً", [
                'return_id' => $returnRequest->id,
                'existing_tx_id' => $existing->id,
            ]);
            return $existing;
        }

        // ═══════════════════════════════════════════════════════════
        // 4) ✅ no_refund: لا ننفذ أي عملية مالية
        // ═══════════════════════════════════════════════════════════
        if ($method === 'no_refund') {
            Log::warning('⏭️ لا استرداد مالي — تسجيل فقط', [
                'return_number' => $returnRequest->return_number,
                'amount'        => $amount,
            ]);

            return \App\Models\Transaction::create([
                'transaction_id'          => 'SKIP-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8)),
                'order_id'                => $returnRequest->order_id,
                'sub_order_id'            => $returnRequest->sub_order_id,
                'customer_id'             => $returnRequest->customer_id,
                'type'                    => 'refund',
                'amount'                  => $amount,
                'currency'                => 'SAR',
                'status'                  => 'completed',
                'payment_method'          => 'no_refund',
                'refund_reason'           => 'إرجاع بدون استرداد مالي: ' . $returnRequest->return_number,
                'original_transaction_id' => $originalPayment?->id,
                'idempotency_key'         => $idempotencyKey,
                'net_amount'              => 0,
                'fee_amount'              => 0,
                'gateway_response'        => ['skipped' => true, 'reason' => 'no_refund'],
                'completed_at'            => now(),
                'ip_address'              => request()?->ip(),
            ]);
        }

        // ═══════════════════════════════════════════════════════════
        // 5) تنفيذ الاسترداد حسب الطريقة
        // ═══════════════════════════════════════════════════════════
        $gatewayData = null;

        switch ($method) {
            case 'wallet':
                $this->refundToWallet($customerUser, $amount, $returnRequest);
                break;


// ✅ الجديد
case 'original':
    $gatewayData = $this->refundViaGateway(
        $originalPayment,
        $amount,
        $returnRequest
    );

    // ✅ فحص نتيجة البوابة
    $gatewayStatus = $gatewayData['status'] ?? null;

    if (!$gatewayData || in_array($gatewayStatus, ['failed', 'error', null], true)) {
        Log::error("❌ فشل الاسترداد عبر البوابة", [
            'return_id'  => $returnRequest->id,
            'gateway'    => $gatewayData,
            'payment_id' => $originalPayment?->gateway_transaction_id,
        ]);

        throw new \Exception(
            "فشل الاسترداد عبر البوابة: " . 
            ($gatewayData['message'] ?? 'خطأ غير معروف')
        );
    }
    break;

            case 'bank_transfer':
                $this->createBankTransferRequest(
                    $customerUser,
                    $amount,
                    $returnRequest
                );
                break;

            default:
                Log::warning("⚠️ طريقة استرداد غير معروفة: {$method} — تحويل إلى wallet");
                $this->refundToWallet($customerUser, $amount, $returnRequest);
                $method = 'wallet';
                break;
        }

        // ═══════════════════════════════════════════════════════════
        // 6) إنشاء Transaction للسجل المالي
        // ═══════════════════════════════════════════════════════════
        return \App\Models\Transaction::create([
            'transaction_id'          => 'REF-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8)),
            'order_id'                => $returnRequest->order_id,
            'sub_order_id'            => $returnRequest->sub_order_id,
            'customer_id'             => $returnRequest->customer_id,
            'type'                    => 'refund',
            'amount'                  => $amount,
            'currency'                => 'SAR',
            'status'                  => $method === 'bank_transfer' ? 'pending' : 'completed',
            'payment_method'          => $method,
            'refund_reason'           => 'إرجاع: ' . $returnRequest->return_number,
            'original_transaction_id' => $originalPayment?->id,
            'idempotency_key'         => $idempotencyKey,
            'gateway_response'        => $gatewayData,
            'completed_at'            => $method === 'bank_transfer' ? null : now(),
            'net_amount'              => $amount,
            'fee_amount'              => 0,
            'ip_address'              => request()?->ip(),
        ]);

    } catch (\Throwable $e) {
        Log::error("❌ [Refund] فشل إنشاء معاملة الاسترداد", [
            'return_id' => $returnRequest->id,
            'amount'    => $amount,
            'error'     => $e->getMessage(),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
            'trace'     => $e->getTraceAsString(),
        ]);

        // ✅ إعادة رمي الاستثناء — أفضل من إرجاع null صامت
        throw $e;
    }
}
/**
 * ✅ تحديد طريقة الاسترداد الفعلية حسب:
 * - طريقة الدفع الأصلية
 * - الطريقة المختارة
 *
 * القاعدة الذهبية:
 * ┌──────────────────────────┬──────────────┬────────────────┐
 * │ طريقة الدفع الأصلية       │ المختارة      │ الفعلية         │
 * ├──────────────────────────┼──────────────┼────────────────┤
 * │ cash_on_delivery         │ original     │ NO_REFUND ⛔    │
 * │ cash_on_delivery         │ wallet       │ wallet         │
 * │ cash_on_delivery         │ bank_transfer│ bank_transfer  │
 * │ wallet                   │ original     │ wallet         │
 * │ wallet                   │ wallet       │ wallet         │
 * │ card/moyasar/hyperpay    │ original     │ original       │
 * │ card/moyasar/hyperpay    │ wallet       │ wallet         │
 * │ (بدون معاملة أصلية)       │ original     │ NO_REFUND ⛔    │
 * └──────────────────────────┴──────────────┴────────────────┘
 */
private function resolveActualRefundMethod(
    string $requested,
    ?\App\Models\Transaction $originalPayment
): string {
    $originalMethod = $originalPayment?->payment_method;

    // ✅ 1) لا معاملة أصلية → لا استرداد
    if (!$originalPayment) {
        return 'no_refund';
    }

    // ✅ 2) COD + original → لا استرداد (المال لم يمر بالنظام)
    if ($originalMethod === 'cash_on_delivery' && $requested === 'original') {
        return 'no_refund';
    }

    // ✅ 3) بطاقة + original → استرداد من البوابة
    if (in_array($originalMethod, ['card', 'moyasar', 'hyperpay']) && $requested === 'original') {
        return empty($originalPayment->gateway_transaction_id) ? 'wallet' : 'original';
    }

    // ✅ 4) محفظة → wallet
    if ($originalMethod === 'wallet') {
        return 'wallet';
    }

    // ✅ 5) الطرق الصالحة الأخرى
    if (in_array($requested, ['wallet', 'bank_transfer'])) {
        return $requested;
    }

    return 'no_refund';
}
/**
 * ✅ معالجة تكاليف شحن الإرجاع
 *
 * - branch:     خصم من محفظة الفرع
 * - customer:   خصم من مبلغ الاسترداد
 * - platform:   تتحمله المنصة
 */
/**
 * ✅ معالجة تكاليف شحن الإرجاع
 *
 * - branch:     خصم من محفظة الفرع
 * - customer:   خصم من مبلغ الاسترداد
 * - platform:   تتحمله المنصة
 * - none:       لا شيء (COD + same)
 */
private function processReturnShippingCost(ReturnRequest $returnRequest): void
{
    $cost   = (float) ($returnRequest->return_shipping_cost ?? 0);
    $paidBy = $returnRequest->return_shipping_paid_by;

    // ✅ تشخيص
    \Log::warning("🔍 [Return Shipping] بدء المعالجة", [
        'return_id'      => $returnRequest->id,
        'return_number'  => $returnRequest->return_number,
        'request_type'   => $returnRequest->request_type,
        'paid_by'        => $paidBy,
        'paid_by_type'   => gettype($paidBy),
        'cost'           => $cost,
        'cost_type'      => gettype($cost),
        'customer_id'    => $returnRequest->customer_id,
        'has_customer'   => $returnRequest->customer ? 'yes' : 'no',
        'has_user'       => $returnRequest->customer?->user ? 'yes' : 'no',
    ]);

    if ($cost <= 0 || !$paidBy || $paidBy === 'none') {
        \Log::warning("⏭️ [Return Shipping] تخطي", [
            'reason' => $cost <= 0 ? 'cost=0' : (!$paidBy ? 'no_paid_by' : 'none_value'),
        ]);
        return;
    }

    \Log::warning("💰 [Return Shipping] تنفيذ", [
        'paid_by' => $paidBy,
        'type'    => $returnRequest->request_type,
    ]);

    match (true) {
        $paidBy === 'branch'
            => $this->chargeBranchForReturnShipping($returnRequest, $cost),

        $paidBy === 'customer' && $returnRequest->request_type === 'replacement'
            => $this->chargeCustomerWalletDirectly($returnRequest, $cost),

        $paidBy === 'customer'
            => $this->deductFromCustomerRefund($returnRequest, $cost),

        $paidBy === 'platform'
            => $this->absorbByPlatform($returnRequest, $cost),

        default => \Log::warning("❌ [Return Shipping] لا توجد حالة تطابق", [
            'paid_by' => $paidBy,
            'type'    => $returnRequest->request_type,
        ]),
    };
}
/**
 * ✅ خصم تكلفة الشحن من محفظة العميل مباشرة (حالة الاستبدال)
 *
 * تُستخدم فقط عندما:
 *  - request_type = replacement
 *  - return_shipping_paid_by = customer
 *
 * السبب: في الاستبدال، refund_amount = فارق السعر فقط
 *        ولا يمكن خصم الشحن منه.
 */
private function chargeCustomerWalletDirectly(ReturnRequest $returnRequest, float $cost): void
{
    \Log::warning("🎯 [Customer Wallet] بدء التنفيذ", [
        'return_id' => $returnRequest->id,
        'cost'      => $cost,
    ]);

    // ✅ تحميل العلاقات (تجاوز مشكلة fresh())
    $customer = \App\Models\Customer::with('user')->find($returnRequest->customer_id);

    if (!$customer) {
        \Log::error("❌ [Customer Wallet] العميل غير موجود", [
            'customer_id' => $returnRequest->customer_id,
        ]);
        return;
    }

    $customerUser = $customer->user;

    if (!$customerUser) {
        \Log::error("❌ [Customer Wallet] مستخدم العميل غير موجود", [
            'customer_id' => $customer->id,
        ]);
        return;
    }

    \Log::warning("✅ [Customer Wallet] العميل محمّل", [
        'user_id'   => $customerUser->id,
        'user_name' => $customerUser->full_name,
        'has_wallet'=> $customerUser->wallet ? 'yes' : 'no',
    ]);

    /** @var \App\Services\WalletService $walletService */
    $walletService = app(\App\Services\WalletService::class);

    $customerWallet = $customerUser->wallet
        ?? $walletService->createWallet($customerUser);

    \Log::warning("✅ [Customer Wallet] المحفظة جاهزة", [
        'wallet_id' => $customerWallet->id,
        'balance'   => $customerWallet->available_balance,
    ]);

    $platformWallet = $this->getPlatformWallet();

    if (!$platformWallet) {
        \Log::error("❌ [Customer Wallet] لا توجد محفظة للمنصة");
        return;
    }

    \Log::warning("✅ [Customer Wallet] محفظة المنصة جاهزة", [
        'wallet_id' => $platformWallet->id,
    ]);

    try {
        DB::transaction(function () use ($customerWallet, $platformWallet, $cost, $returnRequest) {
            $customer = \App\Models\Wallet::lockForUpdate()->find($customerWallet->id);
            $platform = \App\Models\Wallet::lockForUpdate()->find($platformWallet->id);

            if (!$customer || !$platform) {
                \Log::error("❌ [Customer Wallet] فشل قفل المحافظ");
                return;
            }

            $customerBefore = (float) $customer->available_balance;
            $platformBefore = (float) $platform->available_balance;

            // خصم من العميل
            $customer->decrement('available_balance', $cost);
            $customer->refresh();

            // إيداع في المنصة
            $platform->increment('available_balance', $cost);
            $platform->refresh();

            // سجل حركة العميل
            \App\Models\WalletTransaction::create([
                'transaction_id'       => 'WTX-RS-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'wallet_id'            => $customer->id,
                'type'                 => 'return_shipping',
                'affects_balance_type' => 'available',
                'amount'               => -$cost,
                'balance_before'       => $customerBefore,
                'balance_after'        => $customer->available_balance,
                'status'               => 'completed',
                'reference_type'       => 'return',
                'reference_id'         => $returnRequest->id,
                'description'          => "تكلفة شحن إرجاع — {$returnRequest->return_number}",
                'ip_address'           => request()?->ip(),
            ]);

            // سجل حركة المنصة
            \App\Models\WalletTransaction::create([
                'transaction_id'       => 'WTX-RS-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'wallet_id'            => $platform->id,
                'type'                 => 'platform_credit',
                'affects_balance_type' => 'available',
                'amount'               => $cost,
                'balance_before'       => $platformBefore,
                'balance_after'        => $platform->available_balance,
                'status'               => 'completed',
                'reference_type'       => 'return',
                'reference_id'         => $returnRequest->id,
                'description'          => "استلام تكلفة شحن إرجاع من العميل — {$returnRequest->return_number}",
                'ip_address'           => request()?->ip(),
            ]);

            \Log::warning("✅ [Customer Wallet] تم الخصم والإيداع", [
                'cost'            => $cost,
                'customer_before' => $customerBefore,
                'customer_after'  => $customer->available_balance,
                'platform_before' => $platformBefore,
                'platform_after'  => $platform->available_balance,
            ]);
        });
    } catch (\Throwable $e) {
        \Log::error("❌ [Customer Wallet] فشل DB Transaction", [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
        throw $e; // ← أعد الرمي للتصحيح
    }
}
/**
 * ✅ خصم تكلفة الشحن من محفظة الفرع
 */
private function chargeBranchForReturnShipping(ReturnRequest $returnRequest, float $cost): void
{
    $branch = $returnRequest->branch;
    $branchWallet = $branch->user?->wallet;

    if (!$branchWallet) {
        Log::error("❌ لا توجد محفظة للفرع #{$branch->id}");
        return;
    }

    // ✅ حاول الخصم من available_balance أولاً
    if ($branchWallet->available_balance >= $cost) {
        app(\App\Services\WalletService::class)->debit(
            $branchWallet,
            $cost,
            'return_shipping',
            [
                'description'    => "تكلفة شحن إرجاع — {$returnRequest->return_number}",
                'reference_type' => 'return',
                'reference_id'   => $returnRequest->id,
            ]
        );
        Log::warning("✅ خصم {$cost} من محفظة الفرع (available)");
        return;
    }

    // ✅ خصم من pending_balance إذا لم يكن متوفراً
    $branchWallet->decrement('pending_balance', $cost);

    \App\Models\WalletTransaction::create([
        'transaction_id' => 'WTX-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8)),
        'wallet_id'      => $branchWallet->id,
        'type'           => 'return_shipping',
        'amount'         => -$cost,
        'balance_before' => $branchWallet->pending_balance + $cost,
        'balance_after'  => $branchWallet->pending_balance,
        'status'         => 'completed',
        'reference_type' => 'return',
        'reference_id'   => $returnRequest->id,
        'description'    => "تكلفة شحن إرجاع — {$returnRequest->return_number}",
    ]);

    Log::warning("✅ خصم {$cost} من محفظة الفرع (pending)");
}

/**
 * ✅ خصم تكلفة الشحن من مبلغ الاسترداد
 */
private function deductFromCustomerRefund(ReturnRequest $returnRequest, float $cost): void
{
    $newRefundAmount = max(0, (float) $returnRequest->refund_amount - $cost);

    $returnRequest->update([
        'refund_amount' => $newRefundAmount,
        'admin_decision' => ($returnRequest->admin_decision ?? '') .
            "\nتم خصم {$cost} SAR (شحن الإرجاع) من مبلغ الاسترداد",
    ]);

    Log::warning("✅ خصم {$cost} من مبلغ الاسترداد → الجديد: {$newRefundAmount}");
}

/**
 * ✅ تحمّل التكلفة على المنصة
 */
private function absorbByPlatform(ReturnRequest $returnRequest, float $cost): void
{
    $platformWallet = $this->getPlatformWallet();

    if (!$platformWallet) {
        Log::warning("⚠️ لا توجد محفظة للمنصة");
        return;
    }

    $platformWallet->decrement('available_balance', $cost);

    \App\Models\WalletTransaction::create([
        'transaction_id' => 'WTX-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8)),
        'wallet_id'      => $platformWallet->id,
        'type'           => 'platform_debit',
        'amount'         => -$cost,
        'balance_before' => $platformWallet->available_balance + $cost,
        'balance_after'  => $platformWallet->available_balance,
        'status'         => 'completed',
        'reference_type' => 'return',
        'reference_id'   => $returnRequest->id,
        'description'    => "تكلفة شحن إرجاع (المنصة) — {$returnRequest->return_number}",
    ]);

    Log::warning("✅ تم تحميل {$cost} على المنصة");
}

/**
 * ✅ جلب محفظة المنصة
 */
private function getPlatformWallet(): ?\App\Models\Wallet
{
    $platformUser = \App\Models\User::where('user_type', 'super_admin')->first();
    if (!$platformUser) return null;

    return app(\App\Services\WalletService::class)->createWallet($platformUser);
}

/**
 * ✅ استرداد مباشر للمحفظة
 */
/**
 * ✅ استرداد مباشر للمحفظة — مع idempotency
 */
private function refundToWallet($user, float $amount, ReturnRequest $returnRequest): void
{
    $wallet = $user->wallet;

    if (!$wallet) {
        $wallet = app(\App\Services\WalletService::class)->createWallet($user);
    }

    // ✅ Idempotency: هل سبق إيداع هذا الاسترداد؟
    $existing = \App\Models\WalletTransaction::where('wallet_id', $wallet->id)
        ->where('reference_type', 'return')
        ->where('reference_id', $returnRequest->id)
        ->where('type', 'refund')
        ->first();

    if ($existing) {
        Log::info("⏭️ محفظة: استرداد مسبق", [
            'return_number' => $returnRequest->return_number,
            'wallet_id'     => $wallet->id,
        ]);
        return;
    }

    app(\App\Services\WalletService::class)->credit($wallet, $amount, 'refund', [
        'description'    => "استرداد مبلغ — {$returnRequest->return_number}",
        'reference_type' => 'return',
        'reference_id'   => $returnRequest->id,
    ]);

    Log::warning("✅ refundToWallet — تم إيداع {$amount} في محفظة #{$wallet->id}");
}

/**
 * ✅ استرداد عبر البوابة (للبطاقات)
 */
private function refundViaGateway(
    ?\App\Models\Transaction $originalPayment,
    float $amount,
    ReturnRequest $returnRequest
): ?array {
    if (!$originalPayment) {
        throw new \Exception('لا توجد معاملة دفع أصلية');
    }

    $gateway = $originalPayment->gateway;
    $paymentId = $originalPayment->gateway_transaction_id;

    if (!$gateway || !$paymentId) {
        throw new \Exception('بيانات البوابة ناقصة');
    }

    $apiKey = $gateway->getDecryptedApiKey();

    // ═══════════════════════════════════════════════════════
    // ✅ Simulation Mode — إرجاع نجاح محاكى
    // ═══════════════════════════════════════════════════════
    if (empty($apiKey) || str_contains($apiKey, 'placeholder')
        || str_starts_with($paymentId, 'sim_')) {
        Log::warning("🧪 [Simulation] Card refund simulated", [
            'return_id'  => $returnRequest->id,
            'payment_id' => $paymentId,
            'amount'     => $amount,
        ]);

        return [
            'status'       => 'refunded',
            'simulation'   => true,
            'payment_id'   => $paymentId,
            'amount'       => $amount,
            'refunded_at'  => now()->toIso8601String(),
        ];
    }

    // ═══════════════════════════════════════════════════════
    // 🚀 Production — استدعاء Moyasar الحقيقي
    // ═══════════════════════════════════════════════════════
    try {
        if ($gateway->code === 'moyasar') {
            $response = Http::timeout(30)
                ->withBasicAuth($apiKey, '')
                ->post("https://api.moyasar.com/v1/payments/{$paymentId}/refund", [
                    'amount' => (int) ($amount * 100),
                ]);

            if ($response->successful()) {
                $data = $response->json();

                Log::warning("✅ Moyasar refund OK", [
                    'return_id'  => $returnRequest->id,
                    'payment_id' => $paymentId,
                    'response'   => $data,
                ]);

                return $data;
            }

            $error = $response->json()['message'] ?? 'خطأ غير معروف';

            Log::error("❌ Moyasar refund failed", [
                'return_id'  => $returnRequest->id,
                'payment_id' => $paymentId,
                'error'      => $error,
                'response'   => $response->json(),
            ]);

            return ['status' => 'failed', 'message' => $error];
        }

        return ['status' => 'unsupported', 'message' => 'بوابة غير مدعومة'];

    } catch (\Throwable $e) {
        Log::error("❌ refundViaGateway exception: {$e->getMessage()}", [
            'return_id' => $returnRequest->id,
            'trace'     => $e->getTraceAsString(),
        ]);

        return ['status' => 'failed', 'message' => $e->getMessage()];
    }
}

/**
 * ✅ إنشاء طلب تحويل بنكي (يُعالج يدوياً من المشرف)
 */
private function createBankTransferRequest($user, float $amount, ReturnRequest $returnRequest): void
{
    \App\Models\DepositRequest::create([
        'deposit_number'   => 'REF-BNK-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
        'wallet_id'        => $user->wallet?->id,
        'amount'           => $amount,
        'method'           => 'bank_transfer',
        'sender_name'      => $user->full_name,
        'status'           => 'pending',
        'review_notes'     => "استرداد مبلغ إرجاع: {$returnRequest->return_number}",
    ]);

    Log::warning("✅ createBankTransferRequest — تم إنشاء طلب تحويل بنكي");
}

    /**
     * معالجة المخزون بعد الاسترداد.
     */
 /**
 * ✅ معالجة المخزون بعد الاسترداد — حسب حالة المنتج
 */
private function handleInventoryAfterRefund(ReturnRequest $returnRequest): void
{
    // ✅ إذا لم يتطلب فحصاً — يُعاد للمخزون
    if (!$returnRequest->reason?->requires_inspection) {
        $this->restock($returnRequest, 'return');
        return;
    }

    // ✅ يحتاج فحص — اعتمد على product_condition
    $condition = $returnRequest->product_condition ?? 'good';

    if ($condition === 'good') {
        $this->restock($returnRequest, 'return');
    } else {
        // ✅ تالف أو معيب — يُسجَّل بدون إعادة للمخزون
        $this->restock($returnRequest, 'return_damaged', false);
    }
}

/**
 * ✅ إرجاع المخزون — مع دعم المنتجات التالفة
 */
private function restock(
    ReturnRequest $returnRequest,
    string $type = 'return',
    bool $actuallyRestock = true
): void {
    $variant = $returnRequest->orderItem->variant;
    if (!$variant) {
        \Log::warning("لا يوجد variant لإرجاع المخزون", [
            'return_id' => $returnRequest->id,
        ]);
        return;
    }

    $inventory = $variant->inventory()->first();
    if (!$inventory) {
        \Log::warning("لا يوجد inventory record للـ variant {$variant->id}");
        return;
    }

    $balanceBefore = (int) $variant->quantity;

    if ($actuallyRestock) {
        $variant->increment('quantity', $returnRequest->quantity);
        $inventory->increment('quantity', $returnRequest->quantity);
    }

    $variant->refresh();

    \App\Models\InventoryTransaction::create([
        'inventory_id'    => $inventory->id,
        'type'            => $type,
        'quantity'        => $actuallyRestock ? $returnRequest->quantity : 0,
        'quantity_before' => $balanceBefore,
        'quantity_after'  => (int) $variant->quantity,
        'reference_type'  => 'return',
        'reference_id'    => $returnRequest->id,
        'notes'           => $actuallyRestock
            ? "إرجاع منتج من {$returnRequest->return_number}"
            : "منتج تالف من {$returnRequest->return_number} — لم يُعَد للمخزون",
        'performed_by'    => auth()->id(),
    ]);
}

  

    /**
     * استرجاع عمولة المنصة للفرع.
     */
    private function refundBranchCommission(ReturnRequest $returnRequest, SubOrder $subOrder): void
    {
        $commissionRate = $subOrder->commission_rate ?? 0;
        $commissionRefund = $returnRequest->product_refund * ($commissionRate / 100);

        if ($commissionRefund > 0) {
            $subOrder->decrement('commission_amount', $commissionRefund);
            $subOrder->decrement('branch_earning', $commissionRefund);
        }
    }

    /**
     * تحديث الطلب الفرعي بعد الاسترداد.
     */
/**
 * ✅ تحديث الطلب الفرعي والأب بعد الاسترداد — متوازن
 */
private function updateSubOrderAfterRefund(ReturnRequest $returnRequest, SubOrder $subOrder): void
{
    $subOrder->update([
        'subtotal'       => max(0, $subOrder->subtotal - ($returnRequest->product_refund ?? 0)),
        'tax_total'      => max(0, $subOrder->tax_total - ($returnRequest->tax_refund ?? 0)),
        'shipping_total' => max(0, $subOrder->shipping_total - ($returnRequest->shipping_refund ?? 0)),
        'grand_total'    => max(0, $subOrder->grand_total - ($returnRequest->refund_amount ?? 0)),
    ]);

    // ✅ إعادة حساب الطلب الرئيسي بالكامل
    $order = $subOrder->order->fresh();

    $order->update([
        'subtotal'       => $order->subOrders()->sum('subtotal'),
        'tax_total'      => $order->subOrders()->sum('tax_total'),
        'shipping_total' => $order->subOrders()->sum('shipping_total'),
        'grand_total'    => $order->subOrders()->sum('grand_total'),
    ]);
}

    /**
     * حساب مبلغ الاسترداد.
     */
    private function calculateRefund(OrderItem $orderItem, ReturnReason $reason, int $quantity): array
    {
        $unitPrice = $orderItem->unit_price;
        $productRefund = $unitPrice * $quantity;
        $taxRefund = ($orderItem->tax_amount / $orderItem->quantity) * $quantity;
        $shippingRefund = $reason->refund_shipping ? $orderItem->subOrder->shipping_total : 0;
        $total = $productRefund + $taxRefund + $shippingRefund;

        return [
            'product' => round($productRefund, 2),
            'tax' => round($taxRefund, 2),
            'shipping' => round($shippingRefund, 2),
            'total' => round($total, 2),
        ];
    }

    /**
     * حساب رسوم الإرجاع.
     */
    private function calculateReturnFee(ReturnReason $reason, OrderItem $orderItem): float
    {
        // إذا كان السبب "تغيير رأي"، قد تكون هناك رسوم
        if ($reason->category === 'changed_mind') {
            // يمكن جلب الرسوم من جدول return_policies
            $policy = \App\Models\ReturnPolicy::where('scope_type', 'platform')
                ->where('is_active', true)
                ->first();

            if ($policy && $policy->change_of_mind_fee) {
                return $policy->change_of_mind_fee;
            }

            // رسوم افتراضية
            return 10.00;
        }

        return 0;
    }

    /**
     * إنشاء بوليصة إرجاع.
     */
  /**
 * ✅ إنشاء بوليصة إرجاع (نسخة مبسطة)
 */
private function generateReturnLabel(ReturnRequest $returnRequest): void
{
    $trackingNumber = 'RTN-' . strtoupper(\Illuminate\Support\Str::random(10));
    $labelUrl = "https://shipping.example.com/labels/{$returnRequest->return_number}.pdf";

    $returnRequest->update([
        'return_tracking_number' => $trackingNumber,
        'return_label_url'       => $labelUrl,
    ]);

    Log::warning("✅ Return label generated", [
        'return_number'   => $returnRequest->return_number,
        'tracking_number' => $trackingNumber,
    ]);
}

    /**
     * دالة مساعدة: التحقق من نافذة الإرجاع.
     */
    private function validateReturnWindow(OrderItem $orderItem, ReturnReason $reason): void
    {
        $subOrder = $orderItem->subOrder;
        if (!$subOrder || !$subOrder->delivered_at) {
            throw ReturnException::notEligible();
        }

        $maxDays = $reason->max_days_from_delivery ?? 15;
        if ($subOrder->delivered_at->diffInDays(now()) > $maxDays) {
            throw ReturnException::windowExpired();
        }
    }

    /**
     * توليد رقم المرتجع.
     */
    private function generateReturnNumber(): string
    {
        $year = date('Y');
        $count = ReturnRequest::whereYear('created_at', $year)->count() + 1;
        return "RET-{$year}-" . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    /**
     * تسجيل نشاط.
     */
    private function logActivity(ReturnRequest $returnRequest, string $action, ?string $oldStatus = null, ?string $newStatus = null, ?string $comment = null): void
    {
        $userId = auth()->check() ? auth()->id() : null;

        if ($userId && !User::where('id', $userId)->exists()) {
            $userId = null;
        }

        ReturnActivityLog::create([
            'return_request_id' => $returnRequest->id,
            'user_id' => $userId,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'comment' => $comment,
        ]);
    }

    /**
     * إغلاق الطلبات غير النشطة (للمهام المجدولة).
     */
    public function autoCloseInactive(): void
    {
        // إغلاق الطلبات التي لم يرد عليها الفرع خلال المهلة
        $staleReturns = ReturnRequest::where('status', ReturnStatus::PENDING_REVIEW->value)
            ->where('branch_response_deadline', '<', now())
            ->get();

        foreach ($staleReturns as $returnRequest) {
            $this->branchApprove($returnRequest, [
                'notes' => 'تمت الموافقة تلقائياً لعدم رد الفرع في المهلة',
            ]);
        }

        // إلغاء الطلبات التي لم يشحنها العميل خلال المهلة
        $unshippedReturns = ReturnRequest::where('status', ReturnStatus::AWAITING_RETURN->value)
            ->where('customer_return_deadline', '<', now())
            ->get();

        foreach ($unshippedReturns as $returnRequest) {
            $returnRequest->update([
                'status' => ReturnStatus::CANCELLED->value,
                'cancelled_at' => now(),
            ]);

            $this->logActivity($returnRequest, 'auto_cancelled', ReturnStatus::AWAITING_RETURN->value, ReturnStatus::CANCELLED->value, 'انتهت مهلة الشحن');
        }
    }

    /**
     * الموافقة التلقائية إذا تأخر الفرع (للمهام المجدولة).
     */
    public function autoApproveStale(): void
    {
        $staleReturns = ReturnRequest::where('status', ReturnStatus::PENDING_REVIEW->value)
            ->where('branch_response_deadline', '<', now())
            ->get();

        foreach ($staleReturns as $returnRequest) {
            $this->branchApprove($returnRequest, [
                'notes' => 'تمت الموافقة تلقائياً لعدم رد الفرع في المهلة',
            ]);
        }
    }

    /**
     * إلغاء الطلبات غير المشحونة (للمهام المجدولة).
     */
    public function autoCancelUnshipped(): void
    {
        $unshippedReturns = ReturnRequest::where('status', ReturnStatus::AWAITING_RETURN->value)
            ->where('customer_return_deadline', '<', now())
            ->get();

        foreach ($unshippedReturns as $returnRequest) {
            $returnRequest->update([
                'status' => ReturnStatus::CANCELLED->value,
                'cancelled_at' => now(),
            ]);

            $this->logActivity($returnRequest, 'auto_cancelled', ReturnStatus::AWAITING_RETURN->value, ReturnStatus::CANCELLED->value, 'انتهت مهلة الشحن');
        }
    }
}
