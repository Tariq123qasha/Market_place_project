<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // ═══════════════════════════════════════════════════════════
        // كل الإعدادات في مصفوفة واحدة
        // ═══════════════════════════════════════════════════════════
        $settings = [
            // ─── General ───
            ['general', 'site_name',                  'منصتي', true],
            ['general', 'site_description',           'منصة تجارة إلكترونية متعددة الفروع', true],
            ['general', 'site_logo',                  null, true],
            ['general', 'site_logo_dark',             null, true],
            ['general', 'site_favicon',               null, true],
            ['general', 'contact_email',              'info@platform.com', true],
            ['general', 'contact_phone',              '+966500000000', true],
            ['general', 'contact_address',            'الرياض، المملكة العربية السعودية', true],
            ['general', 'timezone',                   'Asia/Riyadh', true],
            ['general', 'default_language',           'ar', true],
            ['general', 'default_currency',           'SAR', true],
            ['general', 'date_format',                'Y-m-d', true],
            ['general', 'maintenance_mode',           false, true],
            ['general', 'maintenance_message',        'المنصة قيد الصيانة حالياً، سنعود قريباً', true],
            ['general', 'maintenance_allowed_ips',    null, true],
            ['general', 'facebook_url',               null, true],
            ['general', 'twitter_url',                null, true],
            ['general', 'instagram_url',              null, true],
            ['general', 'whatsapp_number',            null, true],

            // ─── Store ───
            ['store', 'min_order_amount',             0, true],
            ['store', 'max_order_amount',             null, true],
            ['store', 'guest_checkout',               true, true],
            ['store', 'products_per_page',            24, true],
            ['store', 'price_display',                'including_tax', true],
            ['store', 'enable_compare',               true, true],
            ['store', 'enable_wishlist',              true, true],
            ['store', 'cart_expiry_hours',            24, true],
            ['store', 'payment_timeout_minutes',      30, true],
            ['store', 'out_of_stock_behavior',        'hide', true],
            ['store', 'return_window_days',           15, true],
            ['store', 'allow_change_of_mind_return',  true, true],
            ['store', 'change_of_mind_fee',           10.00, true],
            ['store', 'refund_processing_days',       7, true],

            // ─── Tax ───
            ['tax', 'tax_enabled',                    true, true],
            ['tax', 'tax_name',                       'ضريبة القيمة المضافة', true],
            ['tax', 'tax_rate',                       15.00, true],
            ['tax', 'tax_number',                     '300000000000003', true],
            ['tax', 'prices_include_tax',             true, true],
            ['tax', 'tax_exempt_charities',           false, true],

            // ─── Shipping ───
            ['shipping', 'platform_country',          'SA', true],
            ['shipping', 'allowed_countries',         ['SA', 'AE', 'KW', 'QA', 'BH', 'OM'], true],
            ['shipping', 'default_weight_kg',         0.5, true],
            ['shipping', 'default_box_length_cm',     30, true],
            ['shipping', 'default_box_width_cm',      20, true],
            ['shipping', 'default_box_height_cm',     15, true],
            ['shipping', 'international_shipping',    true, true],
            ['shipping', 'shipping_policy_text',      'يتم التوصيل خلال 3-7 أيام عمل حسب المنطقة', true],

            // ─── Payment ───
            ['payment', 'supported_currencies',       ['SAR', 'USD', 'AED'], true],
            ['payment', 'cod_enabled',                true, true],
            ['payment', 'cod_fee',                    10.00, true],
            ['payment', 'cod_min_amount',             50, true],
            ['payment', 'cod_max_amount',             5000, true],
            ['payment', 'cod_allowed_cities',         ['الرياض', 'جدة', 'الدمام', 'مكة', 'المدينة', 'الخبر'], true],

            // ─── Email ───
            ['email', 'mail_driver',                  'smtp', true],
            ['email', 'mail_host',                    'smtp.mailtrap.io', true],
            ['email', 'mail_port',                    587, true],
            ['email', 'mail_username',                '', true],
            ['email', 'mail_password',                null, true],
            ['email', 'mail_encryption',              'tls', true],
            ['email', 'mail_from_name',               'منصتي', true],
            ['email', 'mail_from_address',            'noreply@platform.com', true],
            ['email', 'mail_logo',                    null, true],
            ['email', 'mail_signature',               'مع تحيات فريق منصتي', true],

            // ─── Security ───
            ['security', 'session_lifetime_minutes',  120, true],
            ['security', 'max_login_attempts',        5, true],
            ['security', 'force_2fa_for_branches',    false, true],
            ['security', 'allow_branch_registration', true, true],
            ['security', 'blocked_ips',               [], true],
            ['security', 'cors_allowed_origins',      '*', true],
            ['security', 'csp_policy',                null, true],

            // ─── Delivery ───
            ['delivery', 'offer_timeout_seconds',                 300, true],
            ['delivery', 'auto_assign_enabled',                   true, true],
            ['delivery', 'auto_assign_sla_seconds',               30, true],
            ['delivery', 'max_attempts',                          3, true],
            ['delivery', 'max_daily_tasks',                       50, true],
            ['delivery', 'max_self_assign_daily',                 30, true],
            ['delivery', 'max_concurrent_tasks',                  5, true],
            ['delivery', 'max_assignment_radius_km',              20, true],
            ['delivery', 'available_tasks_limit',                 50, true],
            ['delivery', 'recommended_tasks_limit',               6, true],
            ['delivery', 'zone_expand_km_step',                   5, true],
            ['delivery', 'max_zone_expand_attempts',              3, true],
            ['delivery', 'max_rejections_before_review',          3, true],
            ['delivery', 'max_rejections_before_escalation',      5, true],
            ['delivery', 'pod_otp_threshold',                     1000, true],
            ['delivery', 'pod_id_verify_threshold',               5000, true],
            ['delivery', 'pod_otp_ttl_minutes',                   5, true],
            ['delivery', 'pod_max_distance_meters',               500, true],
            ['delivery', 'holding_period_days',                   7, true],
            ['delivery', 'min_withdrawal_amount',                 100, true],
            ['delivery', 'self_assign_bonus_per_task',            5, true],
            ['delivery', 'rto_compensation',                      10, true],
            ['delivery', 'default_due_hours',                     24, true],
            ['delivery', 'location_retention_days',               90, true],
            ['delivery', 'tracking_link_ttl_days',                7, true],

            // ─── Agent ───
            ['agent', 'kyc_required',                              true, true],
            ['agent', 'two_factor_required',                       false, true],
            ['agent', 'shift_required',                            true, true],
            ['agent', 'gps_required',                              true, true],
            ['agent', 'default_shift_hours',                       8, true],
            ['agent', 'max_shift_hours',                           12, true],
            ['agent', 'break_minutes_per_shift',                   60, true],
            ['agent', 'weekly_days_off',                           1, true],
            ['agent', 'allow_shift_swap',                          true, true],
            ['agent', 'default_commission_type',                   'per_task', true],
            ['agent', 'default_commission_value',                  15.00, true],
            ['agent', 'speed_bonus_threshold_minutes',             30, true],
            ['agent', 'speed_bonus_amount',                        3.00, true],
            ['agent', 'attendance_bonus_amount',                   100.00, true],
            ['agent', 'no_complaint_bonus_amount',                 200.00, true],
            ['agent', 'milestone_deliveries',                      100, true],
            ['agent', 'milestone_bonus_amount',                    50.00, true],
            ['agent', 'late_penalty_per_minute',                   0.50, true],
            ['agent', 'failure_penalty',                           5.00, true],
            ['agent', 'absence_penalty',                           50.00, true],
            ['agent', 'complaint_penalty',                         25.00, true],
            ['agent', 'min_rating_threshold',                      3.5, true],
            ['agent', 'max_complaints_before_review',              3, true],
            ['agent', 'max_absences_before_suspend',               5, true],
            ['agent', 'recommended_tasks_limit',                   6, true],
            ['agent', 'tasks_per_page',                            15, true],

            // ─── Branch ───
            ['branch', 'allow_registration',                       true, true],
            ['branch', 'require_admin_approval',                   true, true],
            ['branch', 'require_documents',                        true, true],
            ['branch', 'require_tax_number',                       false, true],
            ['branch', 'require_commercial_registration',          true, true],
            ['branch', 'auto_approve_products',                    false, true],
            ['branch', 'require_product_review',                   true, true],
            ['branch', 'max_products_per_branch',                  500, true],
            ['branch', 'max_images_per_product',                   10, true],
            ['branch', 'max_variants_per_product',                 50, true],
            ['branch', 'default_commission_rate',                  10.00, true],
            ['branch', 'default_commission_type',                  'percentage', true],
            ['branch', 'require_subscription',                     false, true],
            ['branch', 'default_plan',                             'basic', true],
            ['branch', 'trial_days',                               14, true],
            ['branch', 'allow_vacation_mode',                      true, true],
            ['branch', 'max_vacation_days_per_year',               30, true],
            ['branch', 'allow_orders_during_vacation',             false, true],
            ['branch', 'max_warehouses_per_branch',                5, true],
            ['branch', 'max_zones_per_branch',                     10, true],
            ['branch', 'min_withdrawal_amount',                    100, true],
            ['branch', 'holding_period_days',                      7, true],
            ['branch', 'max_name_changes_per_year',                2, true],
            ['branch', 'name_change_cooldown_days',                90, true],
        ];

        // ═══════════════════════════════════════════════════════════
        // Insert / Update
        // ═══════════════════════════════════════════════════════════
        foreach ($settings as [$group, $name, $value, $public]) {
            DB::table('settings')->updateOrInsert(
                ['group' => $group, 'name' => $name],
                [
                    'payload'    => json_encode($value, JSON_UNESCAPED_UNICODE),
                    'locked'     => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // Clear cached settings
        \Illuminate\Support\Facades\Cache::flush();

        $this->command->info('✅ Settings seeded: ' . count($settings) . ' entries across 10 groups');
    }
}