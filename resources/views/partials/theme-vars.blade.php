;@php
    $t   = config('theme');
    $p   = $t['colors']['primary'];
    // تحويل hex → "R G B" (لـ Tailwind opacity modifiers)
    $rgb = function ($hex) {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');
        return "$r $g $b";
    };
@endphp

<style>
:root {
    @foreach($p as $k => $v)
    --color-primary-{{ $k }}: {{ $v }};
    --color-primary-{{ $k }}-rgb: {{ $rgb($v) }};
    @endforeach

    --color-body-bg:    {{ $t['colors']['body_bg'] }};
    --color-surface:    {{ $t['colors']['surface'] }};
    --color-text:       {{ $t['colors']['text'] }};
    --color-text-muted: {{ $t['colors']['text_muted'] }};
    --color-border:     {{ $t['colors']['border'] }};
    --color-success:    {{ $t['colors']['success'] }};
    --color-warning:    {{ $t['colors']['warning'] }};
    --color-danger:     {{ $t['colors']['danger'] }};
    --color-info:       {{ $t['colors']['info'] }};

    --font-sans: '{{ $t['fonts']['family'] }}', {{ $t['fonts']['fallback'] }};

    --radius-sm: {{ $t['radius']['sm'] }};
    --radius-md: {{ $t['radius']['md'] }};
    --radius-lg: {{ $t['radius']['lg'] }};
    --radius-xl: {{ $t['radius']['xl'] }};

    --shadow-glow-sm: {{ $t['shadows']['glow_sm'] }};
    --shadow-glow-md: {{ $t['shadows']['glow_md'] }};
}
</style>