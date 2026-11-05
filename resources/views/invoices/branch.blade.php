<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>فاتورة {{ $subOrder->sub_order_number }}</title>
    <style>
        @page {
            size: A4;
            margin: 20px 25px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', 'XBB', 'Noto Sans Arabic', 'Tahoma', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.55;
        }

        /* ═══════ Layout Tables (بديل Flex الموثوق) ═══════ */
        .layout-table {
            width: 100%;
            border-collapse: collapse;
        }
        .layout-table td {
            vertical-align: top;
            padding: 0;
        }

        /* ═══════ Header ═══════ */
        .header {
            padding-bottom: 15px;
            border-bottom: 3px solid #4f46e5;
            margin-bottom: 20px;
        }
        .header-right { text-align: right; width: 55%; }
        .header-left  { text-align: left;  width: 45%; }

        .invoice-title {
            font-size: 26px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 2px;
            letter-spacing: -0.02em;
        }
        .invoice-subtitle {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .invoice-number {
            display: inline-block;
            font-size: 13px;
            font-weight: bold;
            color: #1f2937;
            background: #eef2ff;
            padding: 5px 12px;
            border-radius: 6px;
            margin-top: 8px;
            border: 1px solid #c7d2fe;
        }

        /* ═══════ Store ═══════ */
        .store-logo {
            max-width: 70px;
            max-height: 70px;
            width: auto;
            height: auto;
            margin-bottom: 6px;
        }
        .store-name {
            font-size: 15px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 5px;
        }
        .store-info {
            font-size: 9.5px;
            color: #4b5563;
            line-height: 1.65;
        }
        .store-info .label {
            color: #9ca3af;
            font-weight: normal;
            margin-inline-end: 3px;
        }

        /* ═══════ Info Grid ═══════ */
        .info-grid { margin-bottom: 20px; }
        .info-grid .layout-table td {
            width: 50%;
            padding: 0 6px;
        }
        .info-grid .layout-table td:first-child { padding-inline-end: 8px; padding-inline-start: 0; }
        .info-grid .layout-table td:last-child  { padding-inline-start: 8px; padding-inline-end: 0; }

        .info-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 14px;
        }
        .info-box-title {
            font-size: 10px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1px solid #e5e7eb;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 10.5px;
        }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { color: #6b7280; }
        .info-value { color: #1f2937; font-weight: 600; }

        /* ═══════ Items Table ═══════ */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table thead {
            background: #4f46e5;
            color: #ffffff;
            display: table-header-group;
        }
        .items-table tr { page-break-inside: avoid; }
        .items-table th {
            padding: 10px 8px;
            text-align: right;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .items-table th:first-child { border-top-right-radius: 8px; }
        .items-table th:last-child  { border-top-left-radius: 8px; }
        .items-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 10.5px;
            vertical-align: top;
        }
        .items-table tbody tr:last-child td { border-bottom: 2px solid #e5e7eb; }
        .items-table tbody tr:nth-child(even) { background: #fafafa; }

        .product-name {
            font-weight: bold;
            color: #1f2937;
            font-size: 11px;
        }
        .product-sku {
            font-size: 9px;
            color: #9ca3af;
            margin-top: 2px;
        }
        .product-variant {
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }

        .text-center { text-align: center; }
        .text-left   { text-align: left; }
        .text-right  { text-align: right; }
        .text-mono   { font-variant-numeric: tabular-nums; }

        /* ═══════ Totals ═══════ */
        .totals-wrapper {
            margin-top: 15px;
            page-break-inside: avoid;
        }
        .totals-wrapper .layout-table td {
            vertical-align: top;
        }
        .totals-wrapper .layout-table td:first-child {
            width: 55%;
            padding-inline-end: 15px;
        }
        .totals-wrapper .layout-table td:last-child {
            width: 45%;
        }

        .totals-notes {
            font-size: 10px;
            color: #6b7280;
            line-height: 1.6;
        }
        .totals-notes-title {
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 4px;
            font-size: 10.5px;
        }

        .totals-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 16px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-size: 10.5px;
            color: #4b5563;
        }
        .total-row.discount {
            color: #10b981;
            font-weight: 600;
        }
        .total-row.grand {
            border-top: 2px solid #4f46e5;
            margin-top: 8px;
            padding-top: 10px;
            font-size: 14px;
            font-weight: bold;
            color: #4f46e5;
        }

        /* ═══════ Tax Info ═══════ */
        .tax-info {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 9.5px;
            color: #92400e;
            margin-top: 15px;
            page-break-inside: avoid;
        }
        .tax-info strong { color: #78350f; }

        /* ═══════ Footer ═══════ */
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 9.5px;
            color: #9ca3af;
            page-break-inside: avoid;
        }
        .footer-thanks {
            font-size: 13px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 6px;
        }
        .footer-meta {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #e5e7eb;
            font-size: 9px;
            color: #9ca3af;
        }

        /* ═══════ Status Badge ═══════ */
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.02em;
        }
        .status-paid      { background: #d1fae5; color: #065f46; }
        .status-pending   { background: #fef3c7; color: #92400e; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Header --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div class="header">
    <table class="layout-table">
        <tr>
            <td class="header-right">
                <div class="invoice-title">فاتورة ضريبية</div>
                <div class="invoice-subtitle">Tax Invoice</div>
                <div class="invoice-number">#{{ $subOrder->sub_order_number }}</div>
            </td>
            <td class="header-left">
                @if($subOrder->store?->logo_url)
                <img src="{{ $subOrder->store->logo_url }}" alt="{{ $subOrder->store->name }}" class="store-logo">
                @endif

                <div class="store-name">{{ $subOrder->store?->name ?? 'متجر' }}</div>

                <div class="store-info">
                    @if($subOrder->store?->phone)
                        <div><span class="label">هاتف:</span> <span dir="ltr">{{ $subOrder->store->phone }}</span></div>
                    @endif
                    @if($subOrder->store?->email)
                        <div><span class="label">بريد:</span> <span dir="ltr">{{ $subOrder->store->email }}</span></div>
                    @endif
                    @if($subOrder->store?->address || $subOrder->store?->city)
                        <div><span class="label">العنوان:</span> {{ trim(($subOrder->store->city ?? '') . ' - ' . ($subOrder->store->address ?? ''), ' -') }}</div>
                    @endif
                    @if($subOrder->store?->tax_registration_number)
                        <div><span class="label">الرقم الضريبي:</span> <span dir="ltr">{{ $subOrder->store->tax_registration_number }}</span></div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Info Grid --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div class="info-grid">
    <table class="layout-table">
        <tr>
            {{-- Customer Info --}}
            <td>
                <div class="info-box">
                    <div class="info-box-title">بيانات العميل</div>

                    <div class="info-row">
                        <span class="info-label">الاسم:</span>
                        <span class="info-value">{{ $subOrder->order->customer->user->full_name ?? 'غير محدد' }}</span>
                    </div>

                    @if($subOrder->order->customer->user->phone)
                    <div class="info-row">
                        <span class="info-label">الهاتف:</span>
                        <span class="info-value text-mono" dir="ltr">{{ $subOrder->order->customer->user->phone }}</span>
                    </div>
                    @endif

                    @if($subOrder->order->customer->user->email)
                    <div class="info-row">
                        <span class="info-label">البريد:</span>
                        <span class="info-value" dir="ltr">{{ $subOrder->order->customer->user->email }}</span>
                    </div>
                    @endif

                    @if($subOrder->order->shippingAddress)
                    <div class="info-row">
                        <span class="info-label">العنوان:</span>
                        <span class="info-value">{{ $subOrder->order->shippingAddress->city }}</span>
                    </div>
                    @endif
                </div>
            </td>

            {{-- Invoice Info --}}
            <td>
                <div class="info-box">
                    <div class="info-box-title">بيانات الفاتورة</div>

                    <div class="info-row">
                        <span class="info-label">رقم الطلب:</span>
                        <span class="info-value text-mono">{{ $subOrder->order->order_number }}</span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">رقم الفاتورة:</span>
                        <span class="info-value text-mono">{{ $subOrder->sub_order_number }}</span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">تاريخ الإصدار:</span>
                        <span class="info-value text-mono" dir="ltr">{{ now()->format('Y-m-d') }}</span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">تاريخ الطلب:</span>
                        <span class="info-value text-mono" dir="ltr">{{ $subOrder->created_at->format('Y-m-d') }}</span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">حالة الدفع:</span>
                        <span class="info-value">
                            @php
                                $statusClass = match($subOrder->order->payment_status) {
                                    'paid' => 'status-paid',
                                    'pending' => 'status-pending',
                                    'refunded', 'partially_refunded' => 'status-cancelled',
                                    default => 'status-pending',
                                };
                                $statusLabel = match($subOrder->order->payment_status) {
                                    'paid' => 'مدفوع',
                                    'pending' => 'معلق',
                                    'refunded' => 'مسترد',
                                    'partially_refunded' => 'مسترد جزئياً',
                                    'failed' => 'فشل',
                                    default => $subOrder->order->payment_status,
                                };
                            @endphp
                            <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        </span>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Items Table --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width: 5%;"  class="text-center">#</th>
            <th style="width: 40%;">المنتج</th>
            <th style="width: 10%;" class="text-center">الكمية</th>
            <th style="width: 15%;" class="text-left">السعر</th>
            <th style="width: 15%;" class="text-left">الضريبة</th>
            <th style="width: 15%;" class="text-left">الإجمالي</th>
        </tr>
    </thead>
    <tbody>
        @foreach($subOrder->items as $index => $item)
        <tr>
            <td class="text-center text-mono">{{ $index + 1 }}</td>

            <td>
                <div class="product-name">{{ $item->product_name }}</div>
                @if($item->product_sku)
                <div class="product-sku">SKU: {{ $item->product_sku }}</div>
                @endif
                @if($item->variant_details)
                <div class="product-variant">
                    @foreach($item->variant_details as $key => $value)
                        {{ $key }}: {{ $value }}@if(!$loop->last) | @endif
                    @endforeach
                </div>
                @endif
            </td>

            <td class="text-center text-mono">{{ $item->quantity }}</td>

            <td class="text-left text-mono">{{ number_format($item->unit_price, 2) }} ر.س</td>

            <td class="text-left text-mono">
                {{ number_format($item->tax_amount, 2) }} ر.س
                @if($item->tax_rate > 0)
                <div class="product-sku">({{ $item->tax_rate }}%)</div>
                @endif
            </td>

            <td class="text-left text-mono">
                <strong>{{ number_format($item->line_total, 2) }} ر.س</strong>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Totals --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div class="totals-wrapper">
    <table class="layout-table">
        <tr>
            {{-- Notes --}}
            <td>
                <div class="totals-notes">
                    @if($subOrder->branch_notes)
                    <div class="totals-notes-title">ملاحظات:</div>
                    <div>{{ $subOrder->branch_notes }}</div>
                    @endif

                    @if($subOrder->order->customer_notes)
                    <div class="totals-notes-title" style="margin-top: 10px;">ملاحظات العميل:</div>
                    <div>{{ $subOrder->order->customer_notes }}</div>
                    @endif
                </div>
            </td>

            {{-- Totals Box --}}
            <td>
                <div class="totals-box">
                    <div class="total-row">
                        <span>المجموع الفرعي</span>
                        <span class="text-mono">{{ number_format($subOrder->subtotal, 2) }} ر.س</span>
                    </div>

                    @if($subOrder->discount_total > 0)
                    <div class="total-row discount">
                        <span>الخصم</span>
                        <span class="text-mono">-{{ number_format($subOrder->discount_total, 2) }} ر.س</span>
                    </div>
                    @endif

                    @if($subOrder->shipping_total > 0)
                    <div class="total-row">
                        <span>الشحن</span>
                        <span class="text-mono">{{ number_format($subOrder->shipping_total, 2) }} ر.س</span>
                    </div>
                    @endif

                    @if($subOrder->tax_total > 0)
                    <div class="total-row">
                        <span>{{ $taxName ?? 'ضريبة القيمة المضافة' }}</span>
                        <span class="text-mono">{{ number_format($subOrder->tax_total, 2) }} ر.س</span>
                    </div>
                    @endif

                    <div class="total-row grand">
                        <span>الإجمالي النهائي</span>
                        <span class="text-mono">{{ number_format($subOrder->grand_total, 2) }} ر.س</span>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Tax Info --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@if(!empty($taxNumber) || !empty($taxName))
<div class="tax-info">
    <strong>معلومات ضريبية:</strong>
    @if(!empty($taxName))
        {{ $taxName }}
    @endif
    @if(!empty($taxNumber))
        — الرقم الضريبي للمنصة: <strong dir="ltr">{{ $taxNumber }}</strong>
    @endif
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Footer --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div class="footer">
    <div class="footer-thanks">شكراً لتعاملكم معنا</div>
    <div>
        هذه الفاتورة صادرة إلكترونياً من منصة {{ config('app.name', 'متجر') }}
        — لا تحتاج إلى توقيع أو ختم
    </div>
    <div class="footer-meta">
        تم توليد الفاتورة في: <span class="text-mono" dir="ltr">{{ now()->format('Y-m-d H:i') }}</span>
        @if(!empty($taxNumber))
            | الرقم الضريبي: <span class="text-mono" dir="ltr">{{ $taxNumber }}</span>
        @endif
    </div>
</div>

</body>
</html>