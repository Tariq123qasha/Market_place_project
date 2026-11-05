<?php

/**
 * Settings Metadata — التسميات والأقسام والأنواع.
 *
 * يستخدمه admin/settings/index.blade.php لتوليد الواجهة تلقائياً.
 */
return [

    // ═══════════════════════════════════════════════════════════════
    // General
    // ═══════════════════════════════════════════════════════════════
    'general' => [
        'name' => 'عام',
        'icon' => 'fa-cog',
        'sections' => [
            'identity' => [
                'name'   => 'هوية الموقع',
                'icon'   => 'fa-globe',
                'fields' => [
                    'site_name'        => ['label' => 'اسم الموقع',        'type' => 'text'],
                    'site_description' => ['label' => 'وصف الموقع',         'type' => 'textarea'],
                    'site_logo'        => ['label' => 'الشعار (فاتح)',      'type' => 'image'],
                    'site_logo_dark'   => ['label' => 'الشعار (داكن)',      'type' => 'image'],
                    'site_favicon'     => ['label' => 'الأيقونة المفضلة',   'type' => 'image'],
                ],
            ],
            'contact' => [
                'name'   => 'التواصل',
                'icon'   => 'fa-address-book',
                'fields' => [
                    'contact_email'   => ['label' => 'البريد الإلكتروني', 'type' => 'text'],
                    'contact_phone'   => ['label' => 'رقم الهاتف',        'type' => 'text'],
                    'contact_address' => ['label' => 'العنوان',            'type' => 'textarea'],
                ],
            ],
            'locale' => [
                'name'   => 'الإعدادات الإقليمية',
                'icon'   => 'fa-language',
                'fields' => [
                    'timezone'         => ['label' => 'المنطقة الزمنية', 'type' => 'text'],
                    'default_language' => ['label' => 'اللغة الافتراضية', 'type' => 'text'],
                    'default_currency' => ['label' => 'العملة الافتراضية', 'type' => 'text'],
                    'date_format'      => ['label' => 'صيغة التاريخ',     'type' => 'text'],
                ],
            ],
            'maintenance' => [
                'name'   => 'الصيانة',
                'icon'   => 'fa-tools',
                'fields' => [
                    'maintenance_mode'         => ['label' => 'وضع الصيانة',        'type' => 'boolean'],
                    'maintenance_message'      => ['label' => 'رسالة الصيانة',       'type' => 'textarea'],
                    'maintenance_allowed_ips'  => ['label' => 'عناوين IP المسموحة', 'type' => 'textarea'],
                ],
            ],
            'social' => [
                'name'   => 'وسائل التواصل',
                'icon'   => 'fa-share-alt',
                'fields' => [
                    'facebook_url'     => ['label' => 'فيسبوك',  'type' => 'text'],
                    'twitter_url'      => ['label' => 'تويتر',   'type' => 'text'],
                    'instagram_url'    => ['label' => 'إنستغرام','type' => 'text'],
                    'whatsapp_number'  => ['label' => 'واتساب',  'type' => 'text'],
                ],
            ],
        ],
    ],

    // ═══════════════════════════════════════════════════════════════
    // Store
    // ═══════════════════════════════════════════════════════════════
    'store' => [
        'name' => 'متجر',
        'icon' => 'fa-store',
        'sections' => [
            'orders' => [
                'name'   => 'الطلبات',
                'icon'   => 'fa-shopping-cart',
                'fields' => [
                    'min_order_amount'        => ['label' => 'الحد الأدنى للطلب', 'type' => 'number', 'suffix' => 'ر.س'],
                    'max_order_amount'        => ['label' => 'الحد الأقصى للطلب', 'type' => 'number', 'suffix' => 'ر.س'],
                    'payment_timeout_minutes' => ['label' => 'مهلة الدفع',         'type' => 'number', 'suffix' => 'دقيقة'],
                    'cart_expiry_hours'       => ['label' => 'انتهاء صلاحية السلة','type' => 'number', 'suffix' => 'ساعة'],
                ],
            ],
            'products' => [
                'name'   => 'المنتجات',
                'icon'   => 'fa-box',
                'fields' => [
                    'products_per_page'      => ['label' => 'منتجات لكل صفحة', 'type' => 'number'],
                    'price_display'          => [
                        'label'   => 'عرض الأسعار',
                        'type'    => 'select',
                        'options' => [
                            'including_tax' => 'شامل الضريبة',
                            'excluding_tax' => 'غير شامل الضريبة',
                        ],
                    ],
                    'out_of_stock_behavior'  => [
                        'label'   => 'سلوك نفاد المخزون',
                        'type'    => 'select',
                        'options' => [
                            'hide'        => 'إخفاء',
                            'show'        => 'إظهار',
                            'allow_order' => 'السماح بالطلب',
                        ],
                    ],
                ],
            ],
            'features' => [
                'name'   => 'الميزات',
                'icon'   => 'fa-toggle-on',
                'fields' => [
                    'guest_checkout'  => ['label' => 'الشراء بدون تسجيل', 'type' => 'boolean'],
                    'enable_compare'  => ['label' => 'تفعيل المقارنة',     'type' => 'boolean'],
                    'enable_wishlist' => ['label' => 'تفعيل المفضلة',      'type' => 'boolean'],
                ],
            ],
            'returns' => [
                'name'   => 'الإرجاع والاسترداد',
                'icon'   => 'fa-undo',
                'fields' => [
                    'return_window_days'          => ['label' => 'مهلة الإرجاع',           'type' => 'number', 'suffix' => 'يوم'],
                    'refund_processing_days'      => ['label' => 'مدة معالجة الاسترداد',   'type' => 'number', 'suffix' => 'يوم'],
                    'allow_change_of_mind_return' => ['label' => 'السماح بإرجاع "تغيير رأي"', 'type' => 'boolean'],
                    'change_of_mind_fee'          => ['label' => 'رسوم الإرجاع',           'type' => 'number', 'suffix' => 'ر.س'],
                ],
            ],
        ],
    ],

    // ═══════════════════════════════════════════════════════════════
    // Delivery (Stage 18)
    // ═══════════════════════════════════════════════════════════════
    'delivery' => [
        'name' => 'التوصيل',
        'icon' => 'fa-motorcycle',
        'sections' => [
            'offers' => [
                'name'   => 'العروض والقبول',
                'icon'   => 'fa-paper-plane',
                'fields' => [
                    'offer_timeout_seconds'   => ['label' => 'مهلة العرض',           'type' => 'number',  'suffix' => 'ثانية'],
                    'auto_assign_enabled'     => ['label' => 'الإسناد التلقائي',     'type' => 'boolean'],
                    'auto_assign_sla_seconds' => ['label' => 'SLA الإسناد التلقائي', 'type' => 'number',  'suffix' => 'ثانية'],
                ],
            ],
            'limits' => [
                'name'   => 'الحدود',
                'icon'   => 'fa-tachometer-alt',
                'fields' => [
                    'max_attempts'             => ['label' => 'الحد الأقصى للمحاولات',     'type' => 'number'],
                    'max_daily_tasks'          => ['label' => 'الحد اليومي للمهام',        'type' => 'number', 'suffix' => 'مهمة'],
                    'max_self_assign_daily'    => ['label' => 'الحد اليومي للإسناد الذاتي','type' => 'number', 'suffix' => 'مهمة'],
                    'max_concurrent_tasks'     => ['label' => 'الحد المتزامن',              'type' => 'number', 'suffix' => 'مهمة'],
                    'max_assignment_radius_km' => ['label' => 'أقصى نصف قطر للإسناد',      'type' => 'number', 'suffix' => 'كم'],

                    // ═══ جديد ═══
                    'available_tasks_limit'    => ['label' => 'حد المهام المتاحة المعروضة', 'type' => 'number', 'suffix' => 'مهمة'],
                ],
            ],
            'zone_expansion' => [
                'name'   => 'توسيع النطاق',
                'icon'   => 'fa-expand-arrows-alt',
                'fields' => [
                    'zone_expand_km_step'      => ['label' => 'خطوة التوسيع',         'type' => 'number', 'suffix' => 'كم'],
                    'max_zone_expand_attempts' => ['label' => 'عدد محاولات التوسيع',  'type' => 'number'],
                ],
            ],
            'rejections' => [
                'name'   => 'الرفض والتصعيد',
                'icon'   => 'fa-times-circle',
                'fields' => [
                    'max_rejections_before_review'     => ['label' => 'الرفضات قبل المراجعة', 'type' => 'number'],
                    'max_rejections_before_escalation' => ['label' => 'الرفضات قبل التصعيد', 'type' => 'number'],
                ],
            ],
            'pod' => [
                'name'   => 'إثبات التسليم (POD)',
                'icon'   => 'fa-signature',
                'fields' => [
                    'pod_otp_threshold'       => ['label' => 'حد OTP (مبلغ)',        'type' => 'number', 'suffix' => 'ر.س'],
                    'pod_id_verify_threshold' => ['label' => 'حد تحقق الهوية (مبلغ)', 'type' => 'number', 'suffix' => 'ر.س'],
                    'pod_otp_ttl_minutes'     => ['label' => 'صلاحية OTP',            'type' => 'number', 'suffix' => 'دقيقة'],
                    'pod_max_distance_meters' => ['label' => 'أقصى مسافة للتسليم',    'type' => 'number', 'suffix' => 'متر'],
                ],
            ],
            'finance' => [
                'name'   => 'المالية',
                'icon'   => 'fa-wallet',
                'fields' => [
                    'holding_period_days'        => ['label' => 'فترة احتفاظ الأرباح', 'type' => 'number', 'suffix' => 'يوم'],
                    'min_withdrawal_amount'      => ['label' => 'الحد الأدنى للسحب',   'type' => 'number', 'suffix' => 'ر.س'],
                    'self_assign_bonus_per_task' => ['label' => 'مكافأة الإسناد الذاتي','type' => 'number','suffix' => 'ر.س'],
                    'rto_compensation'           => ['label' => 'تعويض RTO',            'type' => 'number', 'suffix' => 'ر.س'],
                ],
            ],
            'sla' => [
                'name'   => 'SLA والتتبع',
                'icon'   => 'fa-clock',
                'fields' => [
                    'default_due_hours'       => ['label' => 'الوقت المتوقع للتسليم', 'type' => 'number', 'suffix' => 'ساعة'],
                    'location_retention_days' => ['label' => 'الاحتفاظ بالموقع',      'type' => 'number', 'suffix' => 'يوم'],
                    'tracking_link_ttl_days'  => ['label' => 'صلاحية رابط التتبع',    'type' => 'number', 'suffix' => 'يوم'],
                ],
            ],
        ],
    ],

    // ═══════════════════════════════════════════════════════════════
    // Agent (Stage 18)
    // ═══════════════════════════════════════════════════════════════
    'agent' => [
        'name' => 'المندوبون',
        'icon' => 'fa-user-tie',
        'sections' => [
            'requirements' => [
                'name'   => 'المتطلبات',
                'icon'   => 'fa-clipboard-check',
                'fields' => [
                    'kyc_required'        => ['label' => 'توثيق KYC إلزامي',        'type' => 'boolean'],
                    'two_factor_required' => ['label' => 'مصادقة ثنائية إلزامية',  'type' => 'boolean'],
                    'shift_required'      => ['label' => 'الوردية إلزامية',        'type' => 'boolean'],
                    'gps_required'        => ['label' => 'GPS إلزامي',              'type' => 'boolean'],
                ],
            ],
            'shifts' => [
                'name'   => 'الورديات',
                'icon'   => 'fa-clock',
                'fields' => [
                    'default_shift_hours'     => ['label' => 'مدة الوردية الافتراضية', 'type' => 'number', 'suffix' => 'ساعة'],
                    'max_shift_hours'         => ['label' => 'الحد الأقصى للوردية',    'type' => 'number', 'suffix' => 'ساعة'],
                    'break_minutes_per_shift' => ['label' => 'دقائق الاستراحة',        'type' => 'number', 'suffix' => 'دقيقة'],
                    'weekly_days_off'         => ['label' => 'أيام الراحة أسبوعياً',   'type' => 'number', 'suffix' => 'يوم'],
                    'allow_shift_swap'        => ['label' => 'السماح بتبديل الورديات',  'type' => 'boolean'],
                ],
            ],
            'commission' => [
                'name'   => 'العمولة',
                'icon'   => 'fa-percent',
                'fields' => [
                    'default_commission_type' => [
                        'label'   => 'نوع العمولة',
                        'type'    => 'select',
                        'options' => [
                            'per_task'   => 'ثابت لكل مهمة',
                            'percentage' => 'نسبة من القيمة',
                            'hybrid'     => 'مختلط',
                        ],
                    ],
                    'default_commission_value' => ['label' => 'قيمة العمولة', 'type' => 'number'],
                ],
            ],
            'bonuses' => [
                'name'   => 'المكافآت',
                'icon'   => 'fa-gift',
                'fields' => [
                    'speed_bonus_threshold_minutes' => ['label' => 'عتبة مكافأة السرعة',  'type' => 'number', 'suffix' => 'دقيقة'],
                    'speed_bonus_amount'            => ['label' => 'مكافأة السرعة',        'type' => 'number', 'suffix' => 'ر.س'],
                    'attendance_bonus_amount'       => ['label' => 'مكافأة الحضور',         'type' => 'number', 'suffix' => 'ر.س'],
                    'no_complaint_bonus_amount'     => ['label' => 'مكافأة عدم الشكاوى',  'type' => 'number', 'suffix' => 'ر.س'],
                    'milestone_deliveries'          => ['label' => 'عدد التوصيلات للإنجاز','type' => 'number'],
                    'milestone_bonus_amount'        => ['label' => 'مكافأة الإنجاز',        'type' => 'number', 'suffix' => 'ر.س'],
                ],
            ],
            'penalties' => [
                'name'   => 'الخصومات',
                'icon'   => 'fa-minus-circle',
                'fields' => [
                    'late_penalty_per_minute' => ['label' => 'خصم التأخير',   'type' => 'number', 'suffix' => 'ر.س/دقيقة'],
                    'failure_penalty'         => ['label' => 'خصم الفشل',      'type' => 'number', 'suffix' => 'ر.س'],
                    'absence_penalty'         => ['label' => 'خصم الغياب',     'type' => 'number', 'suffix' => 'ر.س'],
                    'complaint_penalty'       => ['label' => 'خصم الشكوى',     'type' => 'number', 'suffix' => 'ر.س'],
                ],
            ],
            'performance' => [
                'name'   => 'الأداء',
                'icon'   => 'fa-chart-line',
                'fields' => [
                    'min_rating_threshold'         => ['label' => 'الحد الأدنى للتقييم',      'type' => 'number'],
                    'max_complaints_before_review' => ['label' => 'الشكاوى قبل المراجعة',     'type' => 'number'],
                    'max_absences_before_suspend'  => ['label' => 'الغيابات قبل الإيقاف',      'type' => 'number'],
                ],
            ],

            // ═══ جديد ═══
            'interface' => [
                'name'   => 'واجهة المستخدم',
                'icon'   => 'fa-desktop',
                'fields' => [
                    'tasks_per_page' => ['label' => 'عدد المهام لكل صفحة', 'type' => 'number', 'suffix' => 'مهمة'],
                ],
            ],
        ],
    ],

    // ═══════════════════════════════════════════════════════════════
    // Branch (Stage 18)
    // ═══════════════════════════════════════════════════════════════
    'branch' => [
        'name' => 'البائعون',
        'icon' => 'fa-store-alt',
        'sections' => [
            'registration' => [
                'name'   => 'التسجيل والموافقة',
                'icon'   => 'fa-user-plus',
                'fields' => [
                    'allow_registration'                 => ['label' => 'السماح بالتسجيل',              'type' => 'boolean'],
                    'require_admin_approval'             => ['label' => 'موافقة المشرف مطلوبة',          'type' => 'boolean'],
                    'require_documents'                  => ['label' => 'الوثائق مطلوبة',                'type' => 'boolean'],
                    'require_tax_number'                 => ['label' => 'الرقم الضريبي مطلوب',          'type' => 'boolean'],
                    'require_commercial_registration'    => ['label' => 'السجل التجاري مطلوب',          'type' => 'boolean'],
                ],
            ],
            'products' => [
                'name'   => 'المنتجات',
                'icon'   => 'fa-box',
                'fields' => [
                    'auto_approve_products'    => ['label' => 'موافقة تلقائية على المنتجات', 'type' => 'boolean'],
                    'require_product_review'   => ['label' => 'مراجعة المنتجات مطلوبة',       'type' => 'boolean'],
                    'max_products_per_branch'  => ['label' => 'الحد الأقصى للمنتجات',         'type' => 'number'],
                    'max_images_per_product'   => ['label' => 'الحد الأقصى للصور',            'type' => 'number'],
                    'max_variants_per_product' => ['label' => 'الحد الأقصى للمتغيرات',       'type' => 'number'],
                ],
            ],
            'commission' => [
                'name'   => 'العمولة',
                'icon'   => 'fa-percent',
                'fields' => [
                    'default_commission_type' => [
                        'label'   => 'نوع العمولة',
                        'type'    => 'select',
                        'options' => [
                            'percentage' => 'نسبة مئوية',
                            'fixed'      => 'مبلغ ثابت',
                        ],
                    ],
                    'default_commission_rate' => ['label' => 'نسبة العمولة', 'type' => 'number', 'suffix' => '%'],
                ],
            ],
            'subscription' => [
                'name'   => 'الاشتراك',
                'icon'   => 'fa-crown',
                'fields' => [
                    'require_subscription' => ['label' => 'الاشتراك إلزامي',  'type' => 'boolean'],
                    'default_plan'         => ['label' => 'الخطة الافتراضية',  'type' => 'text'],
                    'trial_days'           => ['label' => 'أيام التجربة',      'type' => 'number', 'suffix' => 'يوم'],
                ],
            ],
            'vacation' => [
                'name'   => 'الإجازات',
                'icon'   => 'fa-umbrella-beach',
                'fields' => [
                    'allow_vacation_mode'          => ['label' => 'تفعيل وضع الإجازة',         'type' => 'boolean'],
                    'max_vacation_days_per_year'   => ['label' => 'الحد الأقصى للإجازة سنوياً', 'type' => 'number', 'suffix' => 'يوم'],
                    'allow_orders_during_vacation' => ['label' => 'السماح بالطلبات أثناء الإجازة', 'type' => 'boolean'],
                ],
            ],
            'warehouses' => [
                'name'   => 'المستودعات',
                'icon'   => 'fa-warehouse',
                'fields' => [
                    'max_warehouses_per_branch' => ['label' => 'الحد الأقصى للمستودعات', 'type' => 'number'],
                    'max_zones_per_branch'      => ['label' => 'الحد الأقصى للمناطق',    'type' => 'number'],
                ],
            ],
            'finance' => [
                'name'   => 'المالية',
                'icon'   => 'fa-wallet',
                'fields' => [
                    'min_withdrawal_amount' => ['label' => 'الحد الأدنى للسحب',    'type' => 'number', 'suffix' => 'ر.س'],
                    'holding_period_days'   => ['label' => 'فترة احتفاظ الأرباح',  'type' => 'number', 'suffix' => 'يوم'],
                ],
            ],
            'name_changes' => [
                'name'   => 'تغيير الاسم',
                'icon'   => 'fa-signature',
                'fields' => [
                    'max_name_changes_per_year' => ['label' => 'الحد الأقصى لتغييرات الاسم سنوياً', 'type' => 'number'],
                    'name_change_cooldown_days' => ['label' => 'فترة الانتظار',                      'type' => 'number', 'suffix' => 'يوم'],
                ],
            ],
        ],
    ],

    // ═══════════════════════════════════════════════════════════════
    // باقي المجموعات
    // ═══════════════════════════════════════════════════════════════
    'tax' => [
        'name' => 'ضرائب',
        'icon' => 'fa-receipt',
        'sections' => [
            'main' => [
                'name'   => 'إعدادات الضريبة',
                'icon'   => 'fa-receipt',
                'fields' => [
                    'tax_enabled'          => ['label' => 'تفعيل الضريبة',         'type' => 'boolean'],
                    'tax_name'             => ['label' => 'اسم الضريبة',           'type' => 'text'],
                    'tax_rate'             => ['label' => 'نسبة الضريبة',          'type' => 'number', 'suffix' => '%'],
                    'tax_number'           => ['label' => 'الرقم الضريبي',         'type' => 'text'],
                    'prices_include_tax'   => ['label' => 'الأسعار تشمل الضريبة',  'type' => 'boolean'],
                    'tax_exempt_charities' => ['label' => 'إعفاء الجمعيات',         'type' => 'boolean'],
                ],
            ],
        ],
    ],

    'shipping' => [
        'name' => 'شحن',
        'icon' => 'fa-truck',
        'sections' => [
            'main' => [
                'name'   => 'إعدادات الشحن',
                'icon'   => 'fa-truck',
                'fields' => [
                    'default_country'          => ['label' => 'الدولة الافتراضية',     'type' => 'text'],
                    'default_weight_kg'        => ['label' => 'الوزن الافتراضي',        'type' => 'number', 'suffix' => 'كجم'],
                    'default_box_length_cm'    => ['label' => 'طول الصندوق',            'type' => 'number', 'suffix' => 'سم'],
                    'default_box_width_cm'     => ['label' => 'عرض الصندوق',            'type' => 'number', 'suffix' => 'سم'],
                    'default_box_height_cm'    => ['label' => 'ارتفاع الصندوق',         'type' => 'number', 'suffix' => 'سم'],
                    'international_shipping'   => ['label' => 'الشحن الدولي',           'type' => 'boolean'],
                ],
            ],
        ],
    ],

    'payment' => [
        'name' => 'دفع',
        'icon' => 'fa-credit-card',
        'sections' => [
            'cod' => [
                'name'   => 'الدفع عند الاستلام',
                'icon'   => 'fa-money-bill-wave',
                'fields' => [
                    'cod_enabled'        => ['label' => 'تفعيل COD',           'type' => 'boolean'],
                    'cod_fee'            => ['label' => 'رسوم COD',             'type' => 'number', 'suffix' => 'ر.س'],
                    'cod_min_amount'     => ['label' => 'الحد الأدنى للـ COD',  'type' => 'number', 'suffix' => 'ر.س'],
                    'cod_max_amount'     => ['label' => 'الحد الأقصى للـ COD',  'type' => 'number', 'suffix' => 'ر.س'],
                    'cod_allowed_cities' => ['label' => 'المدن المسموحة',        'type' => 'json'],
                ],
            ],
            'currencies' => [
                'name'   => 'العملات',
                'icon'   => 'fa-dollar-sign',
                'fields' => [
                    'supported_currencies' => ['label' => 'العملات المدعومة', 'type' => 'json'],
                ],
            ],
        ],
    ],

    'email' => [
        'name' => 'بريد إلكتروني',
        'icon' => 'fa-envelope',
        'sections' => [
            'smtp' => [
                'name'   => 'إعدادات SMTP',
                'icon'   => 'fa-server',
                'fields' => [
                    'mail_driver'       => ['label' => 'المشغل',       'type' => 'text'],
                    'mail_host'         => ['label' => 'الخادم',        'type' => 'text'],
                    'mail_port'         => ['label' => 'المنفذ',        'type' => 'number'],
                    'mail_username'     => ['label' => 'المستخدم',      'type' => 'text'],
                    'mail_password'     => ['label' => 'كلمة المرور',   'type' => 'password'],
                    'mail_encryption'   => ['label' => 'التشفير',       'type' => 'text'],
                ],
            ],
            'from' => [
                'name'   => 'المرسل',
                'icon'   => 'fa-paper-plane',
                'fields' => [
                    'mail_from_name'    => ['label' => 'اسم المرسل',    'type' => 'text'],
                    'mail_from_address' => ['label' => 'بريد المرسل',   'type' => 'text'],
                    'mail_logo'         => ['label' => 'شعار البريد',   'type' => 'image'],
                    'mail_signature'    => ['label' => 'التوقيع',        'type' => 'textarea'],
                ],
            ],
        ],
    ],

    'security' => [
        'name' => 'أمان',
        'icon' => 'fa-shield-alt',
        'sections' => [
            'auth' => [
                'name'   => 'المصادقة',
                'icon'   => 'fa-lock',
                'fields' => [
                    'session_lifetime_minutes'   => ['label' => 'مدة الجلسة',           'type' => 'number', 'suffix' => 'دقيقة'],
                    'max_login_attempts'         => ['label' => 'محاولات الدخول',        'type' => 'number'],
                    'force_2fa_for_branchs'      => ['label' => '2FA إلزامية للبائعين', 'type' => 'boolean'],
                    'allow_branch_registration'  => ['label' => 'السماح بتسجيل البائعين','type' => 'boolean'],
                ],
            ],
            'network' => [
                'name'   => 'الشبكة',
                'icon'   => 'fa-network-wired',
                'fields' => [
                    'blocked_ips'         => ['label' => 'عناوين IP محظورة', 'type' => 'json'],
                    'cors_allowed_origins'=> ['label' => 'نطاقات CORS',      'type' => 'text'],
                    'csp_policy'          => ['label' => 'سياسة CSP',         'type' => 'textarea'],'recommended_tasks_limit' => [
    'label'  => 'حد المهام الموصى بها للمندوب',
    'type'   => 'number',
    'suffix' => 'مهمة',
],
                ],
            ],
        ],
    ],
];