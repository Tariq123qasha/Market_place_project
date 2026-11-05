<?php
// app/Services/Shipping/ShippingCarrierInterface.php

namespace App\Services\Shipping;

use App\Models\Shipment;

interface ShippingCarrierInterface
{
    /**
     * إنشاء شحنة جديدة عند شركة الشحن
     * @return array [tracking_number, label_url, shipment_id_external]
     */
    public function createShipment(Shipment $shipment): array;

    /**
     * تتبع الشحنة والحصول على الأحداث
     * @return array من الأحداث
     */
    public function trackShipment(string $trackingNumber): array;

    /**
     * إنشاء بوليصة إرجاع
     */
    public function createReturnLabel(Shipment $shipment): string;

    /**
     * حساب تكلفة الشحن المتوقعة (اختياري)
     */
    public function getRates(array $origin, array $destination, float $weight): array;
}