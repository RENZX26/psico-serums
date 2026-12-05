@props(['title' => null, 'heading' => null, 'actions' => null])

@php
    $links = [
        ['admin.dashboard', 'Resumen', 'admin.dashboard', 'M3 12l9-8 9 8M5 10v10h14V10'],
        ['admin.questions.index', 'Preguntas', 'admin.questions.*', 'M9 9a3 3 0 1 1 4 2.8c-.6.3-1 .9-1 1.6V14m0 3h.01M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z'],
        ['admin.import.index', 'Importar CSV', 'admin.import.*', 'M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M12 4v12m0 0l-4-4m4 4l4-4'],
        ['admin.exams.index', 'Exámenes', 'admin.exams.*', 'M9 12h6M9 16h6M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM14 3v5h5'],
        ['admin.decks.index', 'Flashcards', 'admin.decks.*|admin.flashcards.*', 'M4 7h12v12H4zM8 3h12v12'],
        ['admin.catalog.index', 'Áreas y temas', 'admin.catalog.*|admin.areas.*|admin.topics.*', 'M4 6h16M4 12h10M4 18h6'],
        ['admin.sources.index', 'Fuentes', 'admin.sources.*', 'M12 6v13M5 5h5a2 2 0 0 1 2 2 2 2 0 0 1 2-2h5v12h-5a2 2 0 0 0-2 2 2 2 0 0 0-2-2H5z'],
        ['admin.users.index', 'Usuarios', 'admin.users.*', 'M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM21 20v-1a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8'],
        ['admin.love.together', 'Para ella 💗', 'admin.love.*', 'M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.5-9.5 9-9.5 9z'],
        ['admin.audit', 'Auditoría', 'admin.audit', 'M9 12l2 2 4-4M12 3l7 4v5c0 4.5-3 8-7 9-4-1-7-4.5-7-9V7z'],
    ];
@endphp

<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    @include('partials.head', ['title' => $title ? $title.' · Admin' : 'Admin'])
</head>
<body class="min-h-full">
    <div class="lg:flex">
        <aside id="admin-sidebar" class="hidden w-full shrink-0 border-r border-slate-200 bg-slate-100 transition-colors duration-300 lg:sticky lg:top-0 lg:block lg:h-screen lg:w-64">
            <div class="flex h-full flex-col p-4">
                <a href="{{ route('admin.dashboard') }}" class="mb-1 rounded-xl px-2 py-2"><x-logo /></a>
                <p class="mb-6 px-2 text-sm text-slate-500">Panel de administración</p>

                <nav class="flex flex-1 flex-col gap-1" aria-label="Administración">
                    @foreach ($links as [$route, $label, $pattern, $icon])
                        @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
                        <a href="{{ route($route) }}" @class(['side-link', 'side-link-active' => $active]) @if ($active) aria-current="page" @endif>
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            {{ $label }}
                            @if ($route === 'admin.love.together' && ($pendingCheers = \App\Models\CheerMessage::whereNull('replied_at')->count()))
                                <span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-xs font-bold text-white">{{ $pendingCheers }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <div class="mt-6 border-t border-slate-200 pt-4">
                    <x-theme-toggle label class="side-link w-full" />
                    <a href="{{ route('dashboard') }}" class="side-link">← Vista de estudiante</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="side-link w-full">Cerrar sesión</button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-100 px-4 py-3 lg:hidden">
                <x-logo />
                <button type="button" data-toggle="admin-sidebar" aria-controls="admin-sidebar" aria-expanded="false"
                        class="rounded-lg p-2 text-slate-700 hover:bg-white" aria-label="Abrir menú">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>

            <main class="mx-auto max-w-6xl px-4 py-8 sm:px-8 sm:py-10">
                @if ($heading || $actions)
                    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                        <h1 class="text-[1.75rem] leading-tight font-semibold text-slate-900">{{ $heading }}</h1>
                        @if ($actions)
                            <div class="flex flex-wrap gap-2">{{ $actions }}</div>
                        @endif
                    </div>
                @endif

                @include('partials.flash')
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
