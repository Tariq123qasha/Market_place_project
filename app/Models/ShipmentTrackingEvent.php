<?php
// app/Models/ShipmentTrackingEvent.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentTrackingEvent extends Model
{
    protected $fillable = [
        'shipment_id', 'status', 'description', 'location',
        'city', 'country', 'event_timestamp', 'source', 'raw_data',
    ];

    protected $casts = [
        'event_timestamp' => 'datetime',
        'raw_data' => 'array',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}