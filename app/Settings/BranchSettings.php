<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * BranchSettings — إعدادات الفروع/الفروع.
 *
 * المجموعة: branch
 * تُدار من: /admin/settings/branch
 */
class BranchSettings extends Settings
{
    // ═══ التسجيل والموافقة ═══
    public bool $allow_registration;
    public bool $require_admin_approval;
    public bool $require_documents;
    public bool $require_tax_number;
    public bool $require_commercial_registration;

    // ═══ المنتجات ═══
    public bool $auto_approve_products;
    public bool $require_product_review;
    public int $max_products_per_branch;
    public int $max_images_per_product;
    public int $max_variants_per_product;

    // ═══ العمولة الافتراضية للفرع ═══
    public float $default_commission_rate;
    public string $default_commission_type; // percentage | fixed

    // ═══ الاشتراك ═══
    public bool $require_subscription;
    public string $default_plan;
    public int $trial_days;

    // ═══ الإجازات ═══
    public bool $allow_vacation_mode;
    public int $max_vacation_days_per_year;
    public bool $allow_orders_during_vacation;

    // ═══ المستودعات ═══
    public int $max_warehouses_per_branch;
    public int $max_zones_per_branch;

    // ═══ الحدود المالية ═══
    public float $min_withdrawal_amount;
    public int $holding_period_days;

    // ═══ الوقت ═══
    public int $max_name_changes_per_year;
    public int $name_change_cooldown_days;

    public static function group(): string
    {
        return 'branch';
    }

    public static function defaults(): array
    {
        return [
            // التسجيل
            'allow_registration'                    => true,
            'require_admin_approval'                => true,
            'require_documents'                     => true,
            'require_tax_number'                    => false,
            'require_commercial_registration'       => true,

            // المنتجات
            'auto_approve_products'                 => false,
            'require_product_review'                => true,
            'max_products_per_branch'               => 500,
            'max_images_per_product'                => 10,
            'max_variants_per_product'              => 50,

            // العمولة
            'default_commission_rate'               => 10.00,
            'default_commission_type'               => 'percentage',

            // الاشتراك
            'require_subscription'                  => false,
            'default_plan'                          => 'basic',
            'trial_days'                            => 14,

            // الإجازات
            'allow_vacation_mode'                   => true,
            'max_vacation_days_per_year'            => 30,
            'allow_orders_during_vacation'          => false,

            // المستودعات
            'max_warehouses_per_branch'             => 5,
            'max_zones_per_branch'                  => 10,

            // المالية
            'min_withdrawal_amount'                 => 100,
            'holding_period_days'                   => 7,

            // الوقت
            'max_name_changes_per_year'             => 2,
            'name_change_cooldown_days'             => 90,
        ];
    }
}