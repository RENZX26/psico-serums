{{--
    Columnas apiladas: correctas (turquesa) + incorrectas (rosa), una por período.
    items: colección de objetos {label, tip, correct, incorrect, answered, accuracy}
--}}
@props(['items', 'height' => 210])

@php
    $items = collect($items)->values();
    $n = max(1, $items->count());
    $W = 640; $H = $height; $padL = 42; $padR = 8; $padT = 18; $padB = 26;
    $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
    $rawMax = max(1, (int) $items->max('answered'));
    $mag = 10 ** floor(log10($rawMax));
    $niceMax = collect([1, 2, 5, 10])->map(fn ($m) => $m * $mag)->first(fn ($v) => $v >= $rawMax);
    $ticks = [0, $niceMax / 2, $niceMax];
    $slot = $plotW / $n;
    $bw = min(24, $slot * 0.62);
    $y = fn ($v) => $padT + $plotH - ($v / $niceMax) * $plotH;
    $labelEvery = (int) ceil($n / 12);
    $maxIndex = $items->search(fn ($i) => $i->answered === $rawMax);
    // Columna con esquinas superiores redondeadas (4px) y base recta.
    $col = function ($x, $top, $w, $h) {
        if ($h <= 0) return '';
        $r = min(4, $h, $w / 2);
        $b = $top + $h;
        return "M{$x},{$b} L{$x},".($top + $r)." Q{$x},{$top} ".($x + $r).",{$top} L".($x + $w - $r).",{$top} Q".($x + $w).",{$top} ".($x + $w).",".($top + $r)." L".($x + $w).",{$b} Z";
    };
@endphp

<div {{ $attributes }}>
    <div class="mb-2 flex flex-wrap items-center gap-4 text-xs text-slate-600" aria-hidden="true">
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm chart-good"></span> Correctas</span>
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm chart-bad"></span> Incorrectas</span>
    </div>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" role="img" aria-label="Respuestas correctas e incorrectas por período">
        @foreach ($ticks as $t)
            <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($t) }}" y2="{{ $y($t) }}" stroke="#e8e2d9" stroke-width="1"/>
            <text x="{{ $padL - 6 }}" y="{{ $y($t) + 4 }}" text-anchor="end" font-size="11" fill="#6e6a63">{{ number_format($t) }}</text>
        @endforeach

        @foreach ($items as $i => $it)
            @php
                $x = $padL + $i * $slot + ($slot - $bw) / 2;
                $hc = $it->correct / $niceMax * $plotH;
                $hi = $it->incorrect / $niceMax * $plotH;
                $gap = ($hc > 0 && $hi > 0) ? 2 : 0;
                $topC = $padT + $plotH - $hc;
                $pathC = $hc > 0 ? ($hi > 0 ? 'M'.$x.','.($topC + $hc).' L'.$x.','.$topC.' L'.($x + $bw).','.$topC.' L'.($x + $bw).','.($topC + $hc).' Z' : $col($x, $topC, $bw, $hc)) : '';
                $pathI = $hi > 0 ? $col($x, $topC - $gap - $hi, $bw, $hi) : '';
                $tip = $it->tip.' — '.$it->answered.' '.($it->answered === 1 ? 'respuesta' : 'respuestas').($it->answered ? ': '.$it->correct.' correctas, '.$it->incorrect.' incorrectas ('.$it->accuracy.' %)' : '');
            @endphp
            <g data-tip="{{ $tip }}" class="cursor-default">
                <rect x="{{ $padL + $i * $slot }}" y="{{ $padT }}" width="{{ $slot }}" height="{{ $plotH }}" fill="transparent"/>
                @if ($pathC)
                    <path d="{{ $pathC }}" fill="#14805f"/>
                @endif
                @if ($pathI)
                    <path d="{{ $pathI }}" fill="#e99d74"/>
                @endif
                @if ($it->answered && ($n <= 14 || $i === $maxIndex))
                    <text x="{{ $x + $bw / 2 }}" y="{{ $topC - $gap - $hi - 5 }}" text-anchor="middle" font-size="11" font-weight="600" fill="#1e1d1b">{{ $it->answered }}</text>
                @endif
            </g>
            @if ($i % $labelEvery === 0)
                <text x="{{ $padL + $i * $slot + $slot / 2 }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="#6e6a63">{{ $it->label }}</text>
            @endif
        @endforeach
        <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $padT + $plotH }}" y2="{{ $padT + $plotH }}" stroke="#d6cec2" stroke-width="1"/>
    </svg>
</div>
