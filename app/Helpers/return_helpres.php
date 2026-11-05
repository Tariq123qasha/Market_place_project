<?php

if (!function_exists('getReturnActionLabel')) {
    function getReturnActionLabel($action) {
        $labels = [
            'created' => 'تم إنشاء الطلب',
            'branch_approved' => 'موافقة الفرع',
            'branch_rejected' => 'رفض الفرع',
            'customer_shipped' => 'شحن العميل للمنتج',
            'branch_received' => 'استلام الفرع للمنتج',
            'inspection_failed' => 'فشل الفحص',
            'refunded' => 'تم الاسترداد',
            'replaced' => 'تم الاستبدال',
            'cancelled' => 'إلغاء الطلب',
            'escalated' => 'تصعيد للمشرف',
            'admin_approved' => 'موافقة المشرف',
            'admin_rejected' => 'رفض المشرف',
            'auto_cancelled' => 'إلغاء تلقائي',
        ];
        return $labels[$action] ?? $action;
    }
}