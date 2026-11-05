@php
    /* ═══════════════════════════════════════════════════════════════
       قاموس تعريب كامل لمفاتيح الإعدادات
    ═══════════════════════════════════════════════════════════════ */
    $settingLabels = [
        /* ─── GeneralSettings ─── */
        'site_name' => 'اسم الموقع',
        'site_description' => 'وصف الموقع',
        'site_logo' => 'شعار الموقع',
        'site_logo_dark' => 'شعار الوضع الداكن',
        'site_favicon' => 'أيقونة الموقع (Favicon)',
        'contact_email' => 'البريد الإلكتروني للتواصل',
        'contact_phone' => 'هاتف التواصل',
        'contact_address' => 'عنوان التواصل',
        'timezone' => 'المنطقة الزمنية',
        'default_language' => 'اللغة الافتراضية',
        'default_currency' => 'العملة الافتراضية',
        'date_format' => 'تنسيق التاريخ',
        'maintenance_mode' => 'وضع الصيانة',
        'maintenance_message' => 'رسالة وضع الصيانة',
        'maintenance_allowed_ips' => 'عناوين IP المسموح لها',
        'facebook_url' => 'رابط فيسبوك',
        'twitter_url' => 'رابط تويتر',
        'instagram_url' => 'رابط انستغرام',
        'whatsapp_number' => 'رقم واتساب',

        /* ─── StoreSettings ─── */
        'min_order_amount' => 'الحد الأدنى للطلب',
        'max_order_amount' => 'الحد الأقصى للطلب',
        'guest_checkout' => 'السماح بالشراء كزائر',
        'products_per_page' => 'عدد المنتجات لكل صفحة',
        'price_display' => 'طريقة عرض الأسعار',
        'enable_compare' => 'تفعيل المقارنة',
        'enable_wishlist' => 'تفعيل قائمة المفضلة',
        'cart_expiry_hours' => 'صلاحية السلة (ساعات)',
        'payment_timeout_minutes' => 'مهلة الدفع (دقيقة)',
        'out_of_stock_behavior' => 'سلوك نفاد المخزون',
        'return_window_days' => 'مهلة الإرجاع (يوم)',
        'allow_change_of_mind_return' => 'السماح بالإرجاع لأسباب شخصية',
        'change_of_mind_fee' => 'رسوم الإرجاع (تغيير الرأي)',
        'refund_processing_days' => 'مدة معالجة الاسترداد (يوم)',

        /* ─── TaxSettings ─── */
        'tax_enabled' => 'تفعيل الضريبة',
        'tax_name' => 'اسم الضريبة',
        'tax_rate' => 'نسبة الضريبة',
        'tax_number' => 'الرقم الضريبي',
        'prices_include_tax' => 'الأسعار تشمل الضريبة',
        'tax_exempt_charities' => 'إعفاء الجمعيات الخيرية',

        /* ─── PaymentSettings ─── */
        'supported_currencies' => 'العملات المدعومة',
        'cod_enabled' => 'تفعيل الدفع عند الاستلام',
        'cod_fee' => 'رسوم الدفع عند الاستلام',
        'cod_min_amount' => 'الحد الأدنى للدفع عند الاستلام',
        'cod_max_amount' => 'الحد الأقصى للدفع عند الاستلام',
        'cod_allowed_cities' => 'المدن المسموح بها للدفع عند الاستلام',

        /* ─── ShippingSettings ─── */
        'platform_country' => 'دولة المنصة',
        'allowed_countries' => 'الدول المسموح بها',
        'default_weight_kg' => 'الوزن الافتراضي (كجم)',
        'default_box_length_cm' => 'طول الصندوق الافتراضي (سم)',
        'default_box_width_cm' => 'عرض الصندوق الافتراضي (سم)',
        'default_box_height_cm' => 'ارتفاع الصندوق الافتراضي (سم)',
        'international_shipping' => 'الشحن الدولي',
        'shipping_policy_text' => 'نص سياسة الشحن',

        /* ─── SecuritySettings ─── */
        'session_lifetime_minutes' => 'مدة الجلسة (دقيقة)',
        'max_login_attempts' => 'الحد الأقصى لمحاولات الدخول',
        'force_2fa_for_branches' => 'إلزام المصادقة الثنائية للفروع',
        'force_2fa_for_branchs' => 'إلزام المصادقة الثنائية للفروع',
        'allow_branch_registration' => 'السماح بتسجيل الفروع',
        'blocked_ips' => 'عناوين IP المحظورة',
        'cors_allowed_origins' => 'المصادر المسموح بها (CORS)',
        'csp_policy' => 'سياسة أمان المحتوى (CSP)',

        /* ─── BranchSettings ─── */
        'allow_registration' => 'السماح بتسجيل الفروع',
        'require_admin_approval' => 'إلزام موافقة المشرف',
        'require_documents' => 'إلزام رفع المستندات',
        'require_tax_number' => 'إلزام الرقم الضريبي',
        'require_commercial_registration' => 'إلزام السجل التجاري',
        'auto_approve_products' => 'الموافقة التلقائية على المنتجات',
        'require_product_review' => 'إلزام مراجعة المنتجات',
        'max_products_per_branch' => 'الحد الأقصى للمنتجات لكل فرع',
        'max_images_per_product' => 'الحد الأقصى للصور لكل منتج',
        'max_variants_per_product' => 'الحد الأقصى للمتغيرات لكل منتج',
        'default_commission_rate' => 'نسبة العمولة الافتراضية',
        'default_commission_type' => 'نوع العمولة الافتراضي',
        'require_subscription' => 'إلزام الاشتراك',
        'default_plan' => 'الخطة الافتراضية',
        'trial_days' => 'أيام التجربة المجانية',
        'allow_vacation_mode' => 'السماح بوضع الإجازة',
        'max_vacation_days_per_year' => 'الحد الأقصى لأيام الإجازة سنوياً',
        'allow_orders_during_vacation' => 'قبول الطلبات خلال الإجازة',
        'max_warehouses_per_branch' => 'الحد الأقصى للمستودعات لكل فرع',
        'max_zones_per_branch' => 'الحد الأقصى للمناطق لكل فرع',
        'min_withdrawal_amount' => 'الحد الأدنى للسحب',
        'holding_period_days' => 'فترة احتجاز الأرباح (يوم)',
        'max_name_changes_per_year' => 'الحد الأقصى لتغييرات الاسم سنوياً',
        'name_change_cooldown_days' => 'فترة انتظار تغيير الاسم (يوم)',

        /* ─── AgentSettings ─── */
        'kyc_required' => 'إلزام التحقق من الهوية (KYC)',
        'two_factor_required' => 'إلزام المصادقة الثنائية',
        'shift_required' => 'إلزام الورديات',
        'gps_required' => 'إلزام تشغيل GPS',
        'default_shift_hours' => 'مدة الوردية الافتراضية (ساعة)',
        'max_shift_hours' => 'الحد الأقصى لمدة الوردية (ساعة)',
        'break_minutes_per_shift' => 'مدة الاستراحة (دقيقة)',
        'weekly_days_off' => 'أيام الراحة الأسبوعية',
        'allow_shift_swap' => 'السماح بتبادل الورديات',
        'default_commission_value' => 'قيمة العمولة الافتراضية',
        'speed_bonus_threshold_minutes' => 'حد مكافأة السرعة (دقيقة)',
        'speed_bonus_amount' => 'مبلغ مكافأة السرعة',
        'attendance_bonus_amount' => 'مبلغ مكافأة الحضور',
        'no_complaint_bonus_amount' => 'مبلغ مكافأة عدم الشكاوى',
        'milestone_deliveries' => 'عدد التوصيلات للإنجاز',
        'milestone_bonus_amount' => 'مبلغ مكافأة الإنجاز',
        'late_penalty_per_minute' => 'غرامة التأخير لكل دقيقة',
        'failure_penalty' => 'غرامة الفشل في التوصيل',
        'absence_penalty' => 'غرامة الغياب',
        'complaint_penalty' => 'غرامة الشكوى',
        'min_rating_threshold' => 'الحد الأدنى للتقييم',
        'max_complaints_before_review' => 'أقصى عدد شكاوى قبل المراجعة',
        'max_absences_before_suspend' => 'أقصى عدد غيابات قبل الإيقاف',
        'recommended_tasks_limit' => 'حد المهام الموصى بها',
        'tasks_per_page' => 'عدد المهام لكل صفحة',

        /* ─── DeliverySettings ─── */
        'offer_timeout_seconds' => 'مهلة عرض المهمة (ثانية)',
        'auto_assign_enabled' => 'تفعيل الإسناد التلقائي',
        'auto_assign_sla_seconds' => 'مهلة الإسناد التلقائي (ثانية)',
        'max_attempts' => 'الحد الأقصى لمحاولات التوصيل',
        'max_daily_tasks' => 'الحد الأقصى للمهام اليومية',
        'max_self_assign_daily' => 'الحد الأقصى للإسناد الذاتي اليومي',
        'max_concurrent_tasks' => 'الحد الأقصى للمهام المتزامنة',
        'max_assignment_radius_km' => 'نطاق الإسناد (كم)',
        'available_tasks_limit' => 'حد المهام المتاحة المعروضة',
        'zone_expand_km_step' => 'خطوة توسيع المنطقة (كم)',
        'max_zone_expand_attempts' => 'أقصى محاولات توسيع المنطقة',
        'max_rejections_before_review' => 'أقصى رفض قبل المراجعة',
        'max_rejections_before_escalation' => 'أقصى رفض قبل التصعيد',
        'pod_otp_threshold' => 'حد OTP لإثبات التسليم',
        'pod_id_verify_threshold' => 'حد التحقق من الهوية',
        'pod_otp_ttl_minutes' => 'صلاحية OTP (دقيقة)',
        'pod_max_distance_meters' => 'أقصى مسافة للتسليم (متر)',
        'self_assign_bonus_per_task' => 'مكافأة الإسناد الذاتي للمهمة',
        'rto_compensation' => 'تعويض الإرجاع للمستودع',
        'default_due_hours' => 'مهلة التسليم الافتراضية (ساعة)',
        'location_retention_days' => 'مدة الاحتفاظ بالموقع (يوم)',
        'tracking_link_ttl_days' => 'صلاحية رابط التتبع (يوم)',
    ];

    $arabicLabel = function($key) use ($settingLabels) {
        if (isset($settingLabels[$key])) return $settingLabels[$key];

        $parts = explode('.', $key);
        if (count($parts) > 1) {
            $shortKey = end($parts);
            if (isset($settingLabels[$shortKey])) return $settingLabels[$shortKey];
        }

        return ucwords(str_replace('_', ' ', $key));
    };
@endphp