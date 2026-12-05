@props(['value' => 0, 'color' => null])

@php
    $v = max(0, min(100, (int) $value));
    $bar = $color ?? ($v >= 70 ? 'bg-emerald-500' : ($v >= 50 ? 'bg-amber-400' : 'bg-rose-400'));
@endphp

<div {{ $attributes->merge(['class' => 'h-2 w-full overflow-hidden rounded-full bg-slate-100']) }}
     role="progressbar" aria-valuenow="{{ $v }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full rounded-full {{ $bar }} transition-all" style="width: {{ $v }}%"></div>
</div>
