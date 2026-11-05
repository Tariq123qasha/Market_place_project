<?php

namespace App\Services\Gateways;

use App\Models\PaymentGateway;

class GatewayFactory
{
    /**
     * إنشاء كائن البوابة المناسب
     */
    public static function make(PaymentGateway $gateway): PaymentGatewayInterface
    {
        return match ($gateway->code) {
            'moyasar'  => new MoyasarGateway($gateway),
            'hyperpay' => new HyperPayGateway($gateway),
            'tap'      => new TapGateway($gateway),
            'paytabs'  => new PayTabsGateway($gateway),
            default    => throw new \Exception("بوابة غير مدعومة: {$gateway->code}"),
        };
    }
}