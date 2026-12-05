@php $editing = $question->exists; @endphp

<x-layouts.admin :title="$editing ? 'Editar pregunta' : 'Nueva pregunta'" :heading="$editing ? 'Editar pregunta' : 'Nueva pregunta'">
    @if ($editing)
        <x-slot:actions>
            <a href="{{ route('admin.questions.show', $question) }}" class="btn btn-ghost">Cancelar</a>
        </x-slot:actions>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200" role="alert">
            Revisa los campos marcados: {{ $errors->count() }} {{ $errors->count() === 1 ? 'problema' : 'problemas' }}.
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('admin.questions.update', $question) : route('admin.questions.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- Contenido --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="card space-y-5 p-6">
                <div>
                    <label for="statement" class="label">Enunciado</label>
                    <textarea id="statement" name="statement" rows="4" required @class(['input', 'input-error' => $errors->has('statement')])>{{ old('statement', $question->statement) }}</textarea>
                    <x-input-error field="statement" />
                </div>

                <fieldset>
                    <legend class="label">Alternativas <span class="font-normal text-slate-400">— marca la correcta</span></legend>
                    <div class="space-y-3">
                        @foreach ($alternatives as $label => $alt)
                            <div class="rounded-xl border border-slate-200 p-3 has-[input[type=radio]:checked]:border-turq-400 has-[input[type=radio]:checked]:bg-turq-50/50">
                                <div class="flex items-start gap-3">
                                    <label class="flex shrink-0 cursor-pointer flex-col items-center gap-1 pt-1.5" title="Marcar {{ $label }} como correcta">
                                        <input type="radio" name="correct" value="{{ $label }}" @checked($correct === $label) class="size-4 border-slate-300 text-turq-600 focus:ring-turq-500">
                                        <span class="text-sm font-bold text-navy-800">{{ $label }}</span>
                                    </label>
                                    <div class="flex-1 space-y-2">
                                        <input name="alternatives[{{ $label }}][text]" value="{{ $alt['text'] }}" class="input"
                                               placeholder="{{ in_array($label, ['A', 'B']) ? 'Alternativa '.$label : 'Alternativa '.$label.' (opcional)' }}"
                                               aria-label="Texto de la alternativa {{ $label }}">
                                        <details @if ($alt['justification']) open @endif>
                                            <summary class="cursor-pointer text-xs text-slate-500">Justificación si es incorrecta (opcional)</summary>
                                            <textarea name="alternatives[{{ $label }}][justification]" rows="2" class="input mt-2 text-xs" aria-label="Justificación de la alternativa {{ $label }}">{{ $alt['justification'] }}</textarea>
                                        </details>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <x-input-error field="alternatives" />
                    <x-input-error field="correct" />
                </fieldset>

                <div>
                    <label for="explanation" class="label">Explicación de la respuesta correcta</label>
                    <textarea id="explanation" name="explanation" rows="5" @class(['input', 'input-error' => $errors->has('explanation')])
                              placeholder="Explica por qué la respuesta es correcta, para que el estudiante comprenda y no solo memorice.">{{ old('explanation', $question->explanation) }}</textarea>
                    <p class="help">Obligatoria para publicar.</p>
                    <x-input-error field="explanation" />
                </div>
            </section>
        </div>

        {{-- Clasificación --}}
        <div class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="font-bold text-navy-900">Clasificación</h2>
                <div>
                    <label for="area_id" class="label">Área</label>
                    <select id="area_id" name="area_id" required class="input">
                        <option value="">Selecciona…</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" @selected(old('area_id', $question->area_id) == $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error field="area_id" />
                </div>
                <div>
                    <label for="topic_id" class="label">Tema</label>
                    <select id="topic_id" name="topic_id" required class="input" data-depends-on="area_id">
                        <option value="">Selecciona…</option>
                        @foreach ($areas as $area)
                            @foreach ($area->rootTopics as $topic)
                                <option value="{{ $topic->id }}" data-parent="{{ $area->id }}" @selected(old('topic_id', $question->topic_id) == $topic->id)>{{ $topic->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    <x-input-error field="topic_id" />
                </div>
                <div>
                    <label for="subtopic_id" class="label">Subtema <span class="font-normal text-slate-400">(opcional)</span></label>
                    <select id="subtopic_id" name="subtopic_id" class="input" data-depends-on="topic_id">
                        <option value="">Ninguno</option>
                        @foreach ($areas as $area)
                            @foreach ($area->rootTopics as $topic)
                                @foreach ($topic->children as $sub)
                                    <option value="{{ $sub->id }}" data-parent="{{ $topic->id }}" @selected(old('subtopic_id', $question->subtopic_id) == $sub->id)>{{ $sub->name }}</option>
                                @endforeach
                            @endforeach
                        @endforeach
                    </select>
                    <x-input-error field="subtopic_id" />
                </div>
                <div>
                    <label for="difficulty" class="label">Dificultad</label>
                    <select id="difficulty" name="difficulty" class="input">
                        @foreach ($difficulties as $value => $label)
                            <option value="{{ $value }}" @selected(old('difficulty', $question->difficulty?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-xs text-slate-500">¿Falta un tema? <a href="{{ route('admin.topics.create') }}" class="text-turq-700 underline" target="_blank">Créalo aquí</a> y recarga.</p>
            </section>

            <section class="card space-y-4 p-6">
                <h2 class="font-bold text-navy-900">Procedencia</h2>
                <div>
                    <label for="source_id" class="label">Fuente</label>
                    <select id="source_id" name="source_id" class="input">
                        <option value="">Sin fuente</option>
                        @foreach ($sources as $source)
                            <option value="{{ $source->id }}" @selected(old('source_id', $question->source_id) == $source->id)>{{ \Illuminate\Support\Str::limit($source->title, 60) }}</option>
                        @endforeach
                    </select>
                    <x-input-error field="source_id" />
                </div>
                <div>
                    <label for="verification_status" class="label">Verificación</label>
                    <select id="verification_status" name="verification_status" class="input">
                        @foreach ($verificationStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('verification_status', $question->verification_status?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="help">«Oficial verificada» exige una fuente que lo compruebe.</p>
                </div>
                <div>
                    <label for="provenance" class="label">Convocatoria o procedencia</label>
                    <input id="provenance" name="provenance" value="{{ old('provenance', $question->provenance) }}" class="input" placeholder="Ej.: SERUMS 2025-I">
                </div>
            </section>

            <section class="card space-y-4 p-6">
                <h2 class="font-bold text-navy-900">Revisión editorial</h2>
                <div>
                    <label for="editorial_status" class="label">Estado</label>
                    <select id="editorial_status" name="editorial_status" class="input">
                        @foreach ($editorialStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('editorial_status', $question->editorial_status?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="help">Solo las preguntas aprobadas se pueden publicar.</p>
                </div>
            </section>

            <div class="flex flex-col gap-2">
                <button class="btn btn-primary py-3">{{ $editing ? 'Guardar cambios' : 'Guardar pregunta' }}</button>
                @unless ($editing)
                    <button name="after" value="new" class="btn btn-secondary">Guardar y crear otra</button>
                @endunless
            </div>
        </div>
    </form>
</x-layouts.admin>
