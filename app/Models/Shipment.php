<?php
// app/Models/Shipment.php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Shipment extends Model
{
    protected $fillable = [
        'sub_order_id', 'order_id', 'branch_id', 'carrier_id',
        'shipment_number', 'tracking_number', 'tracking_url', 'shipping_label_url',
        'shipping_method_name', 'shipping_cost', 'shipping_address_snapshot',
        'total_weight_kg', 'total_volume_m3', 'package_count', 'status',
        'label_created_at', 'picked_up_at', 'in_transit_at', 'out_for_delivery_at',
        'delivered_at', 'estimated_delivery_date', 'notes', 'delivery_notes','delivery_task_id',
    ];

    protected $casts = [
        'shipping_address_snapshot' => 'array',
        'shipping_cost' => 'decimal:2',
        'total_weight_kg' => 'decimal:2',
        'total_volume_m3' => 'decimal:4',
        'package_count' => 'integer',
        'label_created_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'in_transit_at' => 'datetime',
        'out_for_delivery_at' => 'datetime',
        'delivered_at' => 'datetime',
        'estimated_delivery_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (Shipment $shipment) {
            if (empty($shipment->shipment_number)) {
                $shipment->shipment_number = 'SH-' . date('Y') . '-' . strtoupper(Str::random(6));
            }
        });
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(ShippingCarrier::class, 'carrier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(ShipmentTrackingEvent::class)->orderBy('event_timestamp', 'desc');
    }

    public function isDelivered(): bool
    {
        return $this->status === ShipmentStatus::DELIVERED->value;
    }

  public function updateStatus(string $newStatus): void
{
    // ═══════════════════════════════════════════════════════════
    // ✅ 1) تحديث حالة الشحنة فقط — لا نلمس SubOrder هنا
    // ═══════════════════════════════════════════════════════════
    $this->update(['status' => $newStatus]);

    match ($newStatus) {
        ShipmentStatus::LABEL_CREATED->value    => $this->update(['label_created_at' => now()]),
        ShipmentStatus::PICKED_UP->value        => $this->update(['picked_up_at' => now()]),
        ShipmentStatus::IN_TRANSIT->value       => $this->update(['in_transit_at' => now()]),
        ShipmentStatus::OUT_FOR_DELIVERY->value => $this->update(['out_for_delivery_at' => now()]),
        ShipmentStatus::DELIVERED->value        => $this->update(['delivered_at' => now()]),
        default => null,
    };

    // ═══════════════════════════════════════════════════════════
    // ✅ 2) لا نُحدّث SubOrder هنا
    //    المزامنة تتم عبر ShippingService::syncSubOrderFromShipment
    //    الذي يستدعي OrderService::updateSubOrderStatus → يسجّل history
    // ═══════════════════════════════════════════════════════════
}


    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            ShipmentStatus::PICKED_UP->value,
            ShipmentStatus::IN_TRANSIT->value,
            ShipmentStatus::OUT_FOR_DELIVERY->value,
        ]);
    }
    public function deliveryTask(): BelongsTo
{
    return $this->belongsTo(\App\Models\DeliveryTask::class);
}
}