<!DOCTYPE html>
<html lang="es" class="h-full scroll-smooth">
<head>
    @include('partials.head', ['title' => 'Preparación SERUMS de Psicología'])
    <meta name="description" content="Banco de preguntas, explicaciones y seguimiento de tu rendimiento para preparar el SERUMS de Psicología.">
</head>
<body class="min-h-full bg-white">
    <header class="relative overflow-hidden bg-navy-900 text-white">
        <div class="pointer-events-none absolute -top-40 right-0 size-[32rem] rounded-full bg-turq-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-52 -left-24 size-[28rem] rounded-full bg-navy-500/30 blur-3xl"></div>

        <nav class="relative mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6">
            <x-logo dark />
            <div class="flex items-center gap-2">
                <x-theme-toggle class="text-slate-600 hover:bg-slate-100 hover:text-slate-900" />
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-accent">Ir a mi panel</a>
                @else
                    <a href="{{ route('login') }}" class="nav-link">Ingresar</a>
                    @if ($registrationOpen)
                        <a href="{{ route('register') }}" class="btn btn-accent">Crear cuenta</a>
                    @endif
                @endauth
            </div>
        </nav>

        <div class="relative mx-auto max-w-6xl px-4 pt-14 pb-24 sm:px-6 lg:pt-20 lg:pb-32">
            <div class="max-w-3xl">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-turq-200 ring-1 ring-white/15">
                    <span class="size-1.5 rounded-full bg-turq-400"></span> SERUMS · Psicología
                </p>
                <h1 class="mt-6 text-4xl leading-tight font-extrabold tracking-tight sm:text-5xl lg:text-6xl">
                    Un espacio hecho con amor para que prepares tu SERUMS <span class="text-rose-300">💗</span>
                </h1>
                <p class="mt-6 max-w-2xl text-lg text-navy-100">
                    Practica por área y tema, entiende cada respuesta con su explicación y descubre qué necesitas reforzar.
                    Todo en un solo lugar, desde tu computadora o tu celular.
                </p>
                <div class="mt-10 flex flex-wrap gap-3">
                    <a href="{{ $registrationOpen ? route('register') : route('login') }}" class="btn btn-accent px-6 py-3 text-base">{{ $registrationOpen ? 'Crear mi cuenta' : 'Entrar' }}</a>
                    <a href="#como-funciona" class="btn px-6 py-3 text-base text-white ring-1 ring-white/25 hover:bg-white/10">Cómo funciona</a>
                </div>
            </div>
        </div>
    </header>

    <section id="como-funciona" class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
        <p class="text-sm font-semibold tracking-widest text-turq-600 uppercase">Cómo funciona</p>
        <h2 class="mt-2 max-w-2xl text-3xl font-bold text-navy-900">Practicar, comprender los errores, reforzar y medir.</h2>

        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['01', 'Practica', 'Resuelve preguntas filtrando por área, tema, subtema y dificultad.'],
                ['02', 'Comprende', 'Después de responder ves la clave, la explicación y la fuente.'],
                ['03', 'Refuerza', 'Vuelve a tus preguntas incorrectas y guarda tus favoritas.'],
                ['04', 'Mide', 'Sigue tu porcentaje de aciertos por área y tu meta semanal.'],
            ] as [$n, $t, $d])
                <div class="card p-6">
                    <span class="num text-sm font-medium text-turq-500">{{ $n }}</span>
                    <h3 class="mt-3 text-lg font-bold text-navy-900">{{ $t }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </section>

    @if ($areas->isNotEmpty())
        <section class="bg-slate-50">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                <h2 class="text-3xl font-bold text-navy-900">Áreas de estudio</h2>
                <p class="mt-2 max-w-2xl text-slate-600">
                    Organización de trabajo de la plataforma. Se contrasta con el temario oficial vigente antes de publicar contenido.
                </p>
                <div class="mt-10 flex flex-wrap gap-3">
                    @foreach ($areas as $area)
                        <span class="rounded-full bg-white px-4 py-2 text-sm font-medium text-navy-800 shadow-sm ring-1 ring-slate-200">{{ $area->name }}</span>
                    @endforeach
                </div>
                @if ($publishedCount > 0)
                    <p class="mt-8 text-sm text-slate-500">{{ $publishedCount }} preguntas revisadas disponibles para practicar.</p>
                @endif
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
        <div class="rounded-3xl bg-navy-900 px-8 py-12 text-white sm:px-12">
            <div class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                <div>
                    <h2 class="text-2xl font-bold sm:text-3xl">Cada pregunta que resuelves te acerca a tu meta.</h2>
                    <p class="mt-2 text-navy-100">Y en cada una vas a encontrar una razón más para seguir. Te acompaño.</p>
                </div>
                <a href="{{ $registrationOpen ? route('register') : route('login') }}" class="btn btn-accent px-6 py-3 text-base">{{ $registrationOpen ? 'Crear mi cuenta' : 'Entrar' }}</a>
            </div>
        </div>
    </section>

    <footer class="border-t border-slate-200">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:px-6">
            <x-logo />
            <p>Plataforma independiente de preparación. No está afiliada al MINSA. Las preguntas indican su procedencia.</p>
        </div>
    </footer>
</body>
</html>
