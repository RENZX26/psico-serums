{{--
    Línea de porcentaje (0-100), una sola serie. Los puntos sin dato cortan la línea.
    points: colección de objetos {label, tip, value (?int)}
--}}
@props(['points', 'height' => 180, 'label' => 'Porcentaje'])

@php
    $points = collect($points)->values();
    $n = max(1, $points->count());
    $W = 640; $H = $height; $padL = 42; $padR = 34; $padT = 16; $padB = 26;
    $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
    $x = fn ($i) => $padL + ($n > 1 ? $i * $plotW / ($n - 1) : $plotW / 2);
    $y = fn ($v) => $padT + $plotH - $v / 100 * $plotH;
    // Tramos continuos (un hueco sin datos corta la línea).
    $segments = [];
    $current = [];
    foreach ($points as $i => $p) {
        if ($p->value === null) { if ($current) { $segments[] = $current; $current = []; } continue; }
        $current[] = round($x($i), 1).','.round($y($p->value), 1);
    }
    if ($current) $segments[] = $current;
    $lastIndex = $points->keys()->reverse()->first(fn ($i) => $points[$i]->value !== null);
    $labelEvery = (int) ceil($n / 12);
@endphp

<svg viewBox="0 0 {{ $W }} {{ $H }}" {{ $attributes->merge(['class' => 'h-auto w-full']) }} role="img" aria-label="{{ $label }}">
    @foreach ([0, 50, 100] as $t)
        <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($t) }}" y2="{{ $y($t) }}" stroke="#e8e2d9" stroke-width="1"/>
        <text x="{{ $padL - 6 }}" y="{{ $y($t) + 4 }}" text-anchor="end" font-size="11" fill="#6e6a63">{{ $t }}%</text>
    @endforeach

    @foreach ($segments as $seg)
        @if (count($seg) > 1)
            <polyline points="{{ implode(' ', $seg) }}" fill="none" stroke="#c86d51" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
        @endif
    @endforeach

    @foreach ($points as $i => $p)
        @if ($p->value !== null)
            <g data-tip="{{ $p->tip }} — {{ $p->value }} %">
                <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($p->value), 1) }}" r="10" fill="transparent"/>
                <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($p->value), 1) }}" r="4" fill="#c86d51" stroke="#fff" stroke-width="2"/>
            </g>
        @endif
        @if ($i % $labelEvery === 0)
            <text x="{{ round($x($i), 1) }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="#6e6a63">{{ $p->label }}</text>
        @endif
    @endforeach

    @if ($lastIndex !== null)
        <text x="{{ round($x($lastIndex), 1) + 8 }}" y="{{ round($y($points[$lastIndex]->value), 1) + 4 }}" font-size="12" font-weight="700" fill="#1e1d1b">{{ $points[$lastIndex]->value }}%</text>
    @endif
</svg>
