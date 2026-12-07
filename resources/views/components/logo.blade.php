@props(['dark' => false, 'full' => false])

@if ($full)
    {{-- Logo completo (botella + nombre), para la pantalla de ingreso. --}}
    <img src="{{ asset('img/logo-psico-serums.webp') }}" alt="Psico Serums" width="591" height="478"
         {{ $attributes->merge(['class' => 'h-auto w-56 select-none']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
        <img src="{{ asset('img/logo-icono.webp') }}" alt="" width="192" height="192" class="size-10 shrink-0 select-none" aria-hidden="true">
        <span class="font-display text-[1.2rem] leading-none font-semibold tracking-tight whitespace-nowrap {{ $dark ? 'text-white' : 'text-slate-900' }}">
            Psico Serums
        </span>
    </span>
@endif
