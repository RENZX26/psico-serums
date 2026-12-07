@props(['title' => null, 'heading' => null, 'subheading' => null])

<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-full">
    <div class="grid min-h-screen lg:grid-cols-2">
        <aside class="relative hidden overflow-hidden border-r border-slate-200 bg-slate-100 p-12 transition-colors duration-300 lg:flex lg:flex-col lg:justify-between">
            <a href="{{ route('home') }}" class="relative self-start rounded-xl"><x-logo full class="w-64" /></a>

            <div class="relative max-w-md">
                <h2 class="text-[2.6rem] leading-[1.08] font-semibold text-slate-900">Un lugar tranquilo para prepararte, una pregunta a la vez.</h2>
                <ul class="mt-10 space-y-4 text-[0.95rem] text-slate-600">
                    <li class="flex items-baseline gap-3"><span class="size-1.5 shrink-0 translate-y-[-2px] rounded-full bg-emerald-500"></span> Preguntas por área, tema y dificultad</li>
                    <li class="flex items-baseline gap-3"><span class="size-1.5 shrink-0 translate-y-[-2px] rounded-full bg-emerald-500"></span> La explicación justo después de cada respuesta</li>
                    <li class="flex items-baseline gap-3"><span class="size-1.5 shrink-0 translate-y-[-2px] rounded-full bg-emerald-500"></span> Tu avance por área, semana a semana</li>
                </ul>
            </div>

            <p class="relative text-xs text-slate-500">Plataforma independiente; no está afiliada al MINSA.</p>
        </aside>

        <main class="relative flex items-center justify-center px-4 py-12 sm:px-8">
            <x-theme-toggle class="absolute top-4 right-4 text-slate-500 hover:bg-slate-100 hover:text-slate-900" />
            <div class="w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-8 inline-block lg:hidden"><x-logo full class="w-40" /></a>
                @if ($heading)
                    <h1 class="text-[1.9rem] leading-tight font-semibold text-slate-900">{{ $heading }}</h1>
                @endif
                @if ($subheading)
                    <p class="mt-2 text-sm text-slate-500">{{ $subheading }}</p>
                @endif
                <div class="mt-8">
                    @include('partials.flash')
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
</body>
</html>
