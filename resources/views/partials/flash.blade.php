@php
    $flashStyles = [
        'success' => ['bg-emerald-50 text-emerald-800 ring-emerald-200', 'M5 13l4 4L19 7'],
        'info' => ['bg-sky-50 text-sky-800 ring-sky-200', 'M12 8h.01M11 12h1v4h1'],
        'warning' => ['bg-amber-50 text-amber-800 ring-amber-200', 'M12 9v4m0 4h.01'],
        'error' => ['bg-rose-50 text-rose-800 ring-rose-200', 'M6 18L18 6M6 6l12 12'],
    ];
@endphp

@foreach ($flashStyles as $type => [$classes, $icon])
    @if (session($type))
        <div data-dismissible role="{{ $type === 'error' ? 'alert' : 'status' }}"
             class="mb-6 flex items-start gap-3 rounded-xl px-4 py-3 text-sm ring-1 ring-inset {{ $classes }}">
            <svg class="mt-0.5 size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
            </svg>
            <p class="flex-1">{{ session($type) }}</p>
            <button type="button" data-dismiss class="opacity-60 hover:opacity-100" aria-label="Cerrar aviso">&times;</button>
        </div>
    @endif
@endforeach
