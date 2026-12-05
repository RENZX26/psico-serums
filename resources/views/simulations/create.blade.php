<x-layouts.app title="Nuevo simulacro">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('simulations.index') }}" class="text-sm font-medium text-slate-500 hover:text-navy-900">← Simulacros</a>
        <h1 class="mt-3 text-2xl font-bold text-navy-900 sm:text-3xl">Configura tu simulacro</h1>
        <p class="mt-1 text-slate-500">
            Las respuestas y explicaciones se muestran al terminar. Para resolver un examen anterior completo, entra al
            <a href="{{ route('exams.index') }}" class="font-medium text-turq-700 underline">archivo de exámenes</a>.
        </p>

        <form method="POST" action="{{ route('simulations.store') }}" class="mt-6 space-y-6" id="sim-config">
            @csrf

            <section class="card p-6">
                <h2 class="font-bold text-navy-900">1. Tipo de simulacro</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach (['general' => ['Simulacro general', 'Preguntas de todas las áreas, al azar.'], 'areas' => ['Por áreas', 'Elige las áreas que quieres reforzar.']] as $value => [$label, $help])
                        <label class="option">
                            <input type="radio" name="kind" value="{{ $value }}" class="sr-only" @checked(old('kind', 'general') === $value)>
                            <span class="option-letter">{{ $loop->iteration }}</span>
                            <span class="pt-0.5"><span class="block font-semibold text-navy-900">{{ $label }}</span><span class="text-sm text-slate-500">{{ $help }}</span></span>
                        </label>
                    @endforeach
                </div>
                <x-input-error field="kind" />

                <div class="mt-5" data-areas-box>
                    <p class="label">Áreas <span class="font-normal text-slate-400">(solo para «Por áreas»)</span></p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($areas as $area)
                            <label @class(['flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm', 'opacity-50' => $area->questions_count === 0])>
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="areas[]" value="{{ $area->id }}" @checked(in_array($area->id, old('areas', []))) @disabled($area->questions_count === 0)
                                           class="size-4 rounded border-slate-300 text-turq-600 focus:ring-turq-500">
                                    {{ $area->name }}
                                </span>
                                <span class="text-xs text-slate-400">{{ $area->questions_count }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error field="areas" />
                </div>
            </section>

            <section class="card p-6">
                <h2 class="font-bold text-navy-900">2. Cantidad, tiempo y dificultad</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="count" class="label">Preguntas</label>
                        <input id="count" name="count" type="number" min="{{ $cfg['min_questions'] }}" max="{{ $cfg['max_questions'] }}"
                               value="{{ old('count', min($cfg['default_questions'], max($cfg['min_questions'], $publishedTotal))) }}" class="input" required>
                        <p class="help">Hay {{ $publishedTotal }} publicadas.</p>
                        <x-input-error field="count" />
                    </div>
                    <div>
                        <label for="minutes" class="label">Duración (minutos)</label>
                        <input id="minutes" name="minutes" type="number" min="1" max="{{ $cfg['max_minutes'] }}" data-per-question="{{ $cfg['minutes_per_question'] }}"
                               value="{{ old('minutes', (int) ceil($cfg['default_questions'] * $cfg['minutes_per_question'])) }}" class="input" required>
                        <p class="help">Sugerido: {{ $cfg['minutes_per_question'] }} min por pregunta.</p>
                        <x-input-error field="minutes" />
                    </div>
                    <div>
                        <label for="difficulty" class="label">Dificultad</label>
                        <select id="difficulty" name="difficulty" class="input">
                            <option value="">Mezclada</option>
                            @foreach ($difficulties as $value => $label)
                                <option value="{{ $value }}" @selected(old('difficulty') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-5 space-y-2 text-sm text-slate-700">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="shuffle_alternatives" value="1" @checked(old('shuffle_alternatives', true)) class="size-4 rounded border-slate-300 text-turq-600">
                        Cambiar el orden de las alternativas
                    </label>
                </div>
            </section>

            <div class="rounded-xl bg-navy-50 p-4 text-xs leading-relaxed text-navy-800">
                <strong>Reglas de puntuación:</strong> {{ rtrim(rtrim(number_format(config('serums.simulation.points_correct'), 2), '0'), '.') }} punto(s) por respuesta correcta
                y {{ rtrim(rtrim(number_format(config('serums.simulation.points_incorrect'), 2), '0'), '.') }} por incorrecta; las preguntas sin responder no suman.
                Estas reglas son configurables y no reproducen necesariamente las del examen oficial vigente.
            </div>

            <button class="btn btn-accent w-full py-3 text-base">Empezar simulacro</button>
        </form>
    </div>

    <script>
        // Sugiere la duración al cambiar la cantidad de preguntas y muestra las áreas solo cuando aplican.
        document.addEventListener('DOMContentLoaded', () => {
            const count = document.getElementById('count');
            const minutes = document.getElementById('minutes');
            let touched = false;
            minutes.addEventListener('input', () => { touched = true; });
            count.addEventListener('input', () => {
                if (!touched && count.value) minutes.value = Math.ceil(count.value * Number(minutes.dataset.perQuestion));
            });
            const box = document.querySelector('[data-areas-box]');
            const sync = () => box.classList.toggle('hidden', document.querySelector('input[name=kind]:checked')?.value !== 'areas');
            document.querySelectorAll('input[name=kind]').forEach((r) => r.addEventListener('change', sync));
            sync();
        });
    </script>
</x-layouts.app>
