{{-- ═══════════════════════════════════════════════════════════════════
     Skeleton System — CSS + Templates + Inline Helper
     ─────────────────────────────────────────────────────────────────
     الاستخدام:
       في layout (مرة واحدة):      @include('partials.skeleton')
       داخل الصفحات:                @include('partials.skeleton', ['type' => 'product-card', 'count' => 8])
═══════════════════════════════════════════════════════════════════ --}}

@if(empty($type))
{{-- ═══════════════════════════════════════════════════════════════
     وضع التهيئة — CSS + Templates (يُستدعى من layout مرة واحدة)
═══════════════════════════════════════════════════════════════ --}}

<style>
    /* ─── Base shimmer ─── */
    .gl-sk {
        position: relative;
        overflow: hidden;
        background: #f1f5f9;
        border-radius: 0.5rem;
        isolation: isolate;
    }
    .gl-sk::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(
            90deg,
            transparent 0%,
            rgba(255, 255, 255, 0.7) 50%,
            transparent 100%
        );
        transform: translateX(-100%);
        animation: gl-sk-shimmer 1.6s infinite;
        will-change: transform;
    }
    @keyframes gl-sk-shimmer {
        100% { transform: translateX(100%); }
    }

    /* ─── Shapes ─── */
    .gl-sk-line   { height: 0.75rem; border-radius: 0.25rem; }
    .gl-sk-avatar { border-radius: 9999px; }
    .gl-sk-img    { border-radius: 0.75rem; }

    /* ─── Dark mode ─── */
    @media (prefers-color-scheme: dark) {
        .gl-sk { background: #1e293b; }
        .gl-sk::after {
            background: linear-gradient(
                90deg,
                transparent 0%,
                rgba(255, 255, 255, 0.06) 50%,
                transparent 100%
            );
        }
    }

    /* ─── Reduced motion ─── */
    @media (prefers-reduced-motion: reduce) {
        .gl-sk::after { animation: none; }
    }

    /* ─── Fade-in للحقيقي عند الاستبدال ─── */
    .gl-fade-in {
        animation: gl-fade-in 0.35s ease-out both;
    }
    @keyframes gl-fade-in {
        from { opacity: 0; transform: translateY(4px); }
        to   { opacity: 1; transform: translateY(0); }
    }
</style>

{{-- ═══════════════ Templates — تُستنسخ بـ JS ═══════════════ --}}
@php
    $glTypes = [
        'product-card', 'category-tile', 'brand-tile', 'store-card',
        'review-card', 'banner-card', 'promo-card',
        'table-row', 'list-item', 'text-block',
    ];
@endphp

<div id="gl-skeleton-templates" hidden>
    @foreach($glTypes as $t)
        <template id="gl-tpl-{{ $t }}">
            @include('partials.skeleton-item', ['type' => $t])
        </template>
    @endforeach
</div>

@else

{{-- ═══════════════════════════════════════════════════════════════
     وضع العرض — يُنشئ $count نسخة من skeleton
═══════════════════════════════════════════════════════════════ --}}
@php
    $count = (int) ($count ?? 4);
@endphp
@for($i = 0; $i < $count; $i++)
    @include('partials.skeleton-item', ['type' => $type])
@endfor

@endif