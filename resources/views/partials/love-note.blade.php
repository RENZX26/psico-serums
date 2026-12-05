{{-- Nota de amor que aparece en un momento especial (ver App\Support\Companion). --}}
@php
    $love = session('love_note');
    $titles = [
        'animo' => 'Para cuando cuesta',
        'logro' => '¡Lo lograste!',
        'noche' => 'Ya es tarde…',
        'bienvenida' => 'Hola, mi amor',
        'fecha' => 'Un día especial',
        'general' => 'Una notita',
    ];
@endphp

@if ($love)
    <div data-love-toast data-dismissible role="status"
         class="love-pop fixed right-4 bottom-4 left-4 z-40 mx-auto max-w-sm overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-rose-200 sm:left-auto">
        <div class="flex items-center justify-between bg-gradient-to-r from-rose-500 to-pink-500 px-4 py-2 text-white">
            <p class="text-sm font-semibold">💌 {{ $titles[$love['trigger']] ?? 'Una notita' }}</p>
            <button type="button" data-dismiss class="text-white/80 hover:text-white" aria-label="Cerrar nota">&times;</button>
        </div>
        <div class="p-4">
            <p class="font-hand text-lg leading-snug whitespace-pre-line text-slate-800">{{ $love['message'] }}</p>
            <p class="mt-3 text-right text-sm font-medium text-rose-600">— {{ \App\Support\Love::signature() }}</p>
        </div>
    </div>
@endif
