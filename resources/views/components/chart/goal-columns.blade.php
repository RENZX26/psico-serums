{{--
    Preguntas por semana frente a la meta semanal.
    weeks: colección de objetos {label, tip, count, goal, met, current}
--}}
@props(['weeks', 'height' => 190])

@php
    $weeks = collect($weeks)->values();
    $n = max(1, $weeks->count());
    $goal = (int) ($weeks->first()->goal ?? 1);
    $W = 640; $H = $height; $padL = 42; $padR = 44; $padT = 18; $padB = 26;
    $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
    $rawMax = max($goal, (int) $weeks->max('count'), 1);
    $mag = 10 ** floor(log10($rawMax));
    $niceMax = collect([1, 2, 5, 10])->map(fn ($m) => $m * $mag)->first(fn ($v) => $v >= $rawMax * 1.05) ?? $rawMax;
    $slot = $plotW / $n;
    $bw = min(24, $slot * 0.55);
    $y = fn ($v) => $padT + $plotH - ($v / $niceMax) * $plotH;
    $col = function ($x, $top, $w, $h) {
        if ($h <= 0) return '';
        $r = min(4, $h, $w / 2);
        $b = $top + $h;
        return "M{$x},{$b} L{$x},".($top + $r)." Q{$x},{$top} ".($x + $r).",{$top} L".($x + $w - $r).",{$top} Q".($x + $w).",{$top} ".($x + $w).",".($top + $r)." L".($x + $w).",{$b} Z";
    };
@endphp

<div {{ $attributes }}>
    <div class="mb-2 flex flex-wrap items-center gap-4 text-xs text-slate-600" aria-hidden="true">
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm chart-good"></span> Meta cumplida</span>
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm chart-neutral"></span> Por debajo de la meta</span>
        <span class="flex items-center gap-1.5"><span class="h-0.5 w-4 bg-[#1e1d1b]"></span> Meta ({{ $goal }})</span>
    </div>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" role="img" aria-label="Preguntas respondidas por semana frente a la meta">
        @foreach ([0, $niceMax] as $t)
            <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($t) }}" y2="{{ $y($t) }}" stroke="#e8e2d9" stroke-width="1"/>
            <text x="{{ $padL - 6 }}" y="{{ $y($t) + 4 }}" text-anchor="end" font-size="11" fill="#6e6a63">{{ number_format($t) }}</text>
        @endforeach

        @foreach ($weeks as $i => $w)
            @php
                $x = $padL + $i * $slot + ($slot - $bw) / 2;
                $h = $w->count / $niceMax * $plotH;
                $tip = $w->tip.': '.$w->count.' de '.$w->goal.' preguntas'.($w->met ? ' — meta cumplida' : '').($w->current ? ' (semana en curso)' : '');
            @endphp
            <g data-tip="{{ $tip }}">
                <rect x="{{ $padL + $i * $slot }}" y="{{ $padT }}" width="{{ $slot }}" height="{{ $plotH }}" fill="transparent"/>
                <path d="{{ $col($x, $padT + $plotH - $h, $bw, $h) }}" fill="{{ $w->met ? '#14805f' : '#d6cec2' }}" @if ($w->current && ! $w->met) fill-opacity=".6" @endif/>
                <text x="{{ $x + $bw / 2 }}" y="{{ $padT + $plotH - $h - 5 }}" text-anchor="middle" font-size="11" font-weight="600" fill="#1e1d1b">{{ $w->count }}</text>
            </g>
            <text x="{{ $padL + $i * $slot + $slot / 2 }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="{{ $w->current ? '#1e1d1b' : '#6e6a63' }}" @if ($w->current) font-weight="700" @endif>{{ $w->current ? 'Esta sem.' : $w->label }}</text>
        @endforeach

        <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($goal) }}" y2="{{ $y($goal) }}" stroke="#1e1d1b" stroke-width="1.5"/>
        <text x="{{ $W - $padR + 4 }}" y="{{ $y($goal) + 4 }}" font-size="11" font-weight="600" fill="#1e1d1b">Meta</text>
        <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $padT + $plotH }}" y2="{{ $padT + $plotH }}" stroke="#d6cec2" stroke-width="1"/>
    </svg>
</div>
