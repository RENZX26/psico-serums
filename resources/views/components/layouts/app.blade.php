@props(['title' => null])

@php
    $links = [
        ['dashboard', 'Inicio', 'dashboard'],
        ['practice.index', 'Preguntas', 'practice.*'],
        ['simulations.index', 'Simulacros', 'simulations.*'],
        ['exams.index', 'Exámenes', 'exams.*'],
        ['flashcards.index', 'Flashcards', 'flashcards.*'],
        ['notebook.index', 'Cuaderno', 'notebook.*'],
        ['stats', 'Mi progreso', 'stats|plan.*|history'],
    ];
    $user = auth()->user();
    $love = \App\Support\Love::enabledFor($user);
@endphp

<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-full">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Saltar al contenido</a>

    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-slate-50/85 backdrop-blur-md transition-colors duration-300">
        <nav class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6" aria-label="Principal">
            <a href="{{ route('dashboard') }}" class="rounded-xl"><x-logo /></a>

            <div class="hidden items-center gap-0.5 lg:flex">
                @foreach ($links as [$route, $label, $pattern])
                    <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs(...explode('|', $pattern))])
                       @if (request()->routeIs(...explode('|', $pattern))) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                @if ($love)
                    <a href="{{ route('foryou.index') }}" @class(['ml-1 rounded-full px-3 py-1.5 text-sm font-semibold whitespace-nowrap transition', 'bg-rose-500 text-white shadow-sm' => request()->routeIs('foryou.*'), 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/80 hover:bg-rose-100' => ! request()->routeIs('foryou.*')])>Para ti 💗</a>
                @endif
                @if ($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="nav-link text-turq-700!">Panel admin</a>
                @endif
            </div>

            <div class="hidden items-center gap-3 lg:flex">
                <x-theme-toggle class="text-slate-600 hover:bg-slate-100 hover:text-slate-900" />
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-full py-1 pr-3 pl-1 text-sm font-medium text-slate-700 ring-1 ring-slate-200 transition hover:bg-white">
                    <span class="flex size-7 items-center justify-center rounded-full bg-emerald-500 font-display text-sm font-semibold text-white">{{ mb_substr($user->name, 0, 1) }}</span>
                    <span class="max-w-28 truncate">{{ $user->firstName() }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="nav-link">Salir</button>
                </form>
            </div>

            <button type="button" data-toggle="mobile-menu" aria-controls="mobile-menu" aria-expanded="false"
                    class="rounded-lg p-2 text-slate-700 hover:bg-slate-100 lg:hidden" aria-label="Abrir menú">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </nav>

        <div id="mobile-menu" class="hidden border-t border-slate-200 px-4 pb-4 lg:hidden">
            <div class="flex flex-col gap-1 pt-3">
                @foreach ($links as [$route, $label, $pattern])
                    <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs(...explode('|', $pattern))])>{{ $label }}</a>
                @endforeach
                @if ($love)
                    <a href="{{ route('foryou.index') }}" class="nav-link text-rose-700!">Para ti 💗</a>
                @endif
                <a href="{{ route('plan.index') }}" class="nav-link">Plan de estudio</a>
                <a href="{{ route('history') }}" class="nav-link">Historial</a>
                <a href="{{ route('profile.edit') }}" class="nav-link">Mi perfil</a>
                <x-theme-toggle label class="nav-link w-full justify-start p-2.5 text-slate-600 hover:text-slate-900" />
                @if ($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="nav-link">Panel admin</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="nav-link w-full text-left">Cerrar sesión</button>
                </form>
            </div>
        </div>
    </header>

    <main id="contenido" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
        @include('partials.flash')
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-6xl border-t border-slate-200/70 px-4 pt-6 pb-10 text-center text-xs text-slate-500 sm:px-6">
        @if ($love)
            Hecho con <span class="text-rose-400">💗</span> por {{ \App\Support\Love::hisName() }} para {{ \App\Support\Love::herName($user) }}.
        @else
            Psico Serums: aprende, practica y avanza.
        @endif
        Plataforma independiente; no está afiliada al MINSA.
    </footer>

    @if ($love)
        @include('partials.love-note')
        @include('partials.celebration')
    @endif
</body>
</html>
