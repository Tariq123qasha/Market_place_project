{{-- resources/views/reports/pdf/export.blade.php --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير {{ $reportTitle ?? 'التقرير' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        @page { margin: 20mm 12mm 20mm 12mm; size: A4; }

        body {
            font-family: 'DejaVu Sans', 'Arial', sans-serif;
            direction: rtl; text-align: right;
            font-size: 11px; line-height: 1.55;
            color: #1e293b; background: #ffffff;
        }

        .report-header {
            border-bottom: 3px solid #4F46E5;
            padding-bottom: 14px; margin-bottom: 20px;
        }
        .header-top { width: 100%; margin-bottom: 10px; }
        .header-logo {
            display: inline-block; vertical-align: middle;
            width: 48px; height: 48px;
            background: #4F46E5; color: #ffffff;
            text-align: center; line-height: 48px;
            font-size: 22px; font-weight: bold; border-radius: 10px;
        }
        .header-title-block { display: inline-block; vertical-align: middle; margin-right: 12px; }
        .header-title { font-size: 20px; font-weight: bold; color: #1e1b4b; margin-bottom: 2px; }
        .header-subtitle { font-size: 11px; color: #64748b; }

        .header-meta { margin-top: 12px; padding-top: 10px; border-top: 1px dashed #e2e8f0; }
        .meta-item { display: inline-block; margin-left: 20px; font-size: 10px; color: #475569; }
        .meta-item strong { color: #1e293b; font-weight: bold; }
        .meta-item .dot {
            display: inline-block; width: 5px; height: 5px;
            background: #4F46E5; border-radius: 50%;
            margin-left: 4px; vertical-align: middle;
        }

        .info-row { width: 100%; margin-bottom: 20px; border-collapse: separate; border-spacing: 8px 0; }
        .info-badge {
            padding: 10px 12px; background: #f8fafc;
            border: 1px solid #e2e8f0; border-radius: 8px;
            text-align: center; width: 33.33%;
        }
        .info-badge-label {
            display: block; font-size: 9px; color: #64748b;
            text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;
        }
        .info-badge-value { display: block; font-size: 14px; font-weight: bold; color: #4F46E5; }
        .info-badge-value.accent-emerald { color: #059669; }
        .info-badge-value.accent-amber { color: #d97706; }

        .data-table {
            width: 100%; border-collapse: collapse; margin-top: 6px;
            border: 1px solid #e2e8f0; overflow: hidden;
        }
        .data-table thead { background: #4F46E5; }
        .data-table thead th {
            padding: 10px 8px; color: #ffffff; font-size: 11px; font-weight: bold;
            text-align: right; border-left: 1px solid rgba(255, 255, 255, 0.15);
            letter-spacing: 0.3px;
        }
        .data-table thead th:last-child { border-left: none; }
        .data-table tbody td {
            padding: 8px; font-size: 10.5px; text-align: right;
            border-bottom: 1px solid #f1f5f9; border-left: 1px solid #f1f5f9;
            color: #334155;
        }
        .data-table tbody td:last-child { border-left: none; }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .data-table tbody tr:nth-child(even) { background: #f8fafc; }

        .empty-state { text-align: center; padding: 60px 20px; color: #94a3b8; font-size: 12px; }
        .empty-icon {
            display: inline-block; width: 60px; height: 60px;
            background: #f1f5f9; border-radius: 50%;
            line-height: 60px; font-size: 28px;
            color: #cbd5e1; margin-bottom: 12px;
        }
        .empty-title { font-size: 14px; font-weight: bold; color: #475569; margin-bottom: 4px; }
        .empty-desc { font-size: 11px; color: #94a3b8; }

        .report-footer {
            position: fixed; bottom: -10mm; left: 0; right: 0;
            padding-top: 10px; border-top: 1px solid #e2e8f0;
            font-size: 9px; color: #94a3b8; text-align: center;
        }
        .footer-row { width: 100%; }
        .footer-left { display: inline-block; text-align: right; width: 48%; vertical-align: middle; }
        .footer-right { display: inline-block; text-align: left; width: 48%; vertical-align: middle; }
        .footer-brand { color: #4F46E5; font-weight: bold; }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-mono { font-family: 'DejaVu Sans Mono', 'Courier New', monospace; }
        .font-bold { font-weight: bold; }
        .num { direction: ltr; display: inline-block; }
    </style>
</head>
<body>

@php
    $reportTitles = [
        'sales'     => 'تقرير المبيعات',
        'financial' => 'التقرير المالي',
        'products'  => 'تقرير المنتجات',
        'customers' => 'تقرير العملاء',
        'inventory' => 'تقرير المخزون',
        'delivery'  => 'تقرير التوصيل',
    ];

    $title = $reportTitles[$type] ?? 'تقرير';
    $siteName = $appSettings['general']['site_name'] ?? config('app.name', 'منصتي');
@endphp

{{-- HEADER --}}
<div class="report-header">
    <div class="header-top">
        <div class="header-logo">{{ mb_substr($siteName, 0, 1) }}</div>
        <div class="header-title-block">
            <div class="header-title">{{ $title }}</div>
            <div class="header-subtitle">{{ $siteName }} — نظام التقارير</div>
        </div>
    </div>

    <div class="header-meta">
        <span class="meta-item">
            <span class="dot"></span>
            <strong>من تاريخ:</strong> <span class="num">{{ $dateFrom }}</span>
        </span>
        <span class="meta-item">
            <span class="dot"></span>
            <strong>إلى تاريخ:</strong> <span class="num">{{ $dateTo }}</span>
        </span>
        <span class="meta-item">
            <span class="dot"></span>
            <strong>تاريخ الإنشاء:</strong> <span class="num">{{ now()->format('Y-m-d H:i') }}</span>
        </span>
    </div>
</div>

{{-- INFO BADGES --}}
@if(isset($data['headers']) && isset($data['rows']) && count($data['rows']) > 0)
<table class="info-row">
    <tr>
        <td class="info-badge">
            <span class="info-badge-label">عدد السجلات</span>
            <span class="info-badge-value">{{ number_format(count($data['rows'])) }}</span>
        </td>
        <td class="info-badge">
            <span class="info-badge-label">عدد الأعمدة</span>
            <span class="info-badge-value accent-emerald">{{ number_format(count($data['headers'])) }}</span>
        </td>
        <td class="info-badge">
            <span class="info-badge-label">نوع التقرير</span>
            <span class="info-badge-value accent-amber">{{ $title }}</span>
        </td>
    </tr>
</table>
@endif

{{-- DATA TABLE --}}
@if(isset($data['headers']) && isset($data['rows']) && count($data['rows']) > 0)
<table class="data-table">
    <thead>
        <tr>
            <th style="width: 40px;">#</th>
            @foreach($data['headers'] as $header)
            <th>{{ $header }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($data['rows'] as $index => $row)
        <tr>
            <td class="num" style="color: #94a3b8;">{{ $index + 1 }}</td>
            @foreach($row as $cell)
            <td>{{ $cell }}</td>
            @endforeach
        </tr>
        @endforeach
    </tbody>
</table>
@else
{{-- EMPTY STATE — ✅ استبدال 📊 بـ SVG-look بسيط --}}
<div class="empty-state">
    <div class="empty-icon" style="font-family: 'DejaVu Sans', sans-serif;">&#9633;</div>
    <div class="empty-title">لا توجد بيانات</div>
    <div class="empty-desc">لم يتم العثور على بيانات لهذا التقرير في النطاق الزمني المحدد</div>
</div>
@endif

{{-- FOOTER --}}
<div class="report-footer">
    <div class="footer-row">
        <span class="footer-left">
            تم الإنشاء تلقائياً بواسطة <span class="footer-brand">{{ $siteName }}</span>
        </span>
        <span class="footer-right">
            © <span class="num">{{ now()->year }}</span> جميع الحقوق محفوظة
        </span>
    </div>
</div>

</body>
</html>