<nav class="-mt-4 mb-6 flex flex-wrap gap-1 text-sm" aria-label="Para ella">
    @foreach ([
        ['admin.love.together', 'Cómo va ella'],
        ['admin.love.notes', 'Notas de amor'],
        ['admin.love.letters', 'Cartas'],
        ['admin.love.rewards', 'Vales'],
        ['admin.love.settings', 'Personalizar'],
    ] as [$r, $l])
        <a href="{{ route($r) }}" @class(['rounded-lg px-3 py-1.5 font-medium', 'bg-rose-500 text-white' => request()->routeIs($r), 'text-slate-600 hover:bg-rose-50' => ! request()->routeIs($r)])>{{ $l }}</a>
    @endforeach
</nav>
