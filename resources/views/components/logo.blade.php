@props(['dark' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="flex size-9 items-center justify-center rounded-xl {{ $dark ? 'bg-white/10 ring-1 ring-white/15 text-turq-300' : 'bg-turq-500 text-white' }}">
        <svg viewBox="0 0 32 32" class="size-6" aria-hidden="true">
            <path d="M10 23V9h7a4.5 4.5 0 0 1 0 9h-7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="22.5" cy="23" r="2" fill="currentColor"/>
        </svg>
    </span>
    <span class="font-display text-[1.2rem] leading-none font-semibold tracking-tight whitespace-nowrap {{ $dark ? 'text-white' : 'text-slate-900' }}">
        Psico Serums
    </span>
</span>
