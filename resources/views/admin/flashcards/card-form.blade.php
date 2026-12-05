@php $editing = $card->exists; @endphp

<x-layouts.admin :title="$editing ? 'Editar tarjeta' : 'Nueva tarjeta'" :heading="($editing ? 'Editar tarjeta' : 'Nueva tarjeta').' · '.$deck->title">
    <form method="POST" action="{{ $editing ? route('admin.decks.cards.update', [$deck, $card]) : route('admin.decks.cards.store', $deck) }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="card space-y-5 p-6 lg:col-span-2">
            <div>
                <label for="front" class="label">Frente — pregunta o concepto</label>
                <textarea id="front" name="front" rows="3" required class="input" placeholder="Ej.: ¿Qué estima el coeficiente alfa de Cronbach?">{{ old('front', $card->front) }}</textarea>
                <x-input-error field="front" />
            </div>
            <div>
                <label for="back" class="label">Reverso — respuesta</label>
                <textarea id="back" name="back" rows="5" required class="input" placeholder="Respuesta breve y precisa. Puedes agregar una línea de contexto.">{{ old('back', $card->back) }}</textarea>
                <x-input-error field="back" />
            </div>
            <div>
                <label for="tags" class="label">Etiquetas <span class="font-normal text-slate-400">(separadas por comas)</span></label>
                <input id="tags" name="tags" value="{{ old('tags', implode(', ', $card->tags ?? [])) }}" class="input" placeholder="psicometría, confiabilidad">
            </div>
        </section>

        <div class="space-y-6">
            <section class="card space-y-4 p-6">
                @if ($editing)
                    <div>
                        <label for="flashcard_deck_id" class="label">Mazo</label>
                        <select id="flashcard_deck_id" name="flashcard_deck_id" class="input">
                            @foreach ($decks as $d)
                                <option value="{{ $d->id }}" @selected($card->flashcard_deck_id === $d->id)>{{ $d->title }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="area_id" class="label">Área</label>
                    <select id="area_id" name="area_id" required class="input">
                        <option value="">Selecciona…</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" @selected(old('area_id', $card->area_id) == $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error field="area_id" />
                </div>
                <div>
                    <label for="topic_id" class="label">Tema o subtema</label>
                    <select id="topic_id" name="topic_id" class="input" data-depends-on="area_id">
                        <option value="">Ninguno</option>
                        @foreach ($areas as $area)
                            @foreach ($area->rootTopics as $topic)
                                <option value="{{ $topic->id }}" data-parent="{{ $area->id }}" @selected(old('topic_id', $card->topic_id) == $topic->id)>{{ $topic->name }}</option>
                                @foreach ($topic->children as $sub)
                                    <option value="{{ $sub->id }}" data-parent="{{ $area->id }}" @selected(old('topic_id', $card->topic_id) == $sub->id)>— {{ $sub->name }}</option>
                                @endforeach
                            @endforeach
                        @endforeach
                    </select>
                    <x-input-error field="topic_id" />
                </div>
                <div>
                    <label for="difficulty" class="label">Dificultad</label>
                    <select id="difficulty" name="difficulty" class="input">
                        @foreach ($difficulties as $value => $label)
                            <option value="{{ $value }}" @selected(old('difficulty', $card->difficulty?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="source_id" class="label">Fuente</label>
                    <select id="source_id" name="source_id" class="input">
                        <option value="">Sin fuente</option>
                        @foreach ($sources as $source)
                            <option value="{{ $source->id }}" @selected(old('source_id', $card->source_id) == $source->id)>{{ \Illuminate\Support\Str::limit($source->title, 50) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="question_uuid" class="label">Pregunta relacionada <span class="font-normal text-slate-400">(UUID, opcional)</span></label>
                    <input id="question_uuid" name="question_uuid" value="{{ $questionUuid }}" class="input font-mono text-xs" placeholder="Aparece en el detalle de la pregunta">
                    <p class="help">Enlaza la tarjeta con el cuaderno de errores de esa pregunta.</p>
                    <x-input-error field="question_uuid" />
                </div>
            </section>

            <div class="flex flex-col gap-2">
                @unless ($editing)
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="publish" value="1" @checked(old('publish')) class="size-4 rounded border-slate-300 text-turq-600"> Publicar al guardar
                    </label>
                @endunless
                <button class="btn btn-primary py-3">{{ $editing ? 'Guardar cambios' : 'Guardar tarjeta' }}</button>
                @unless ($editing)
                    <button name="after" value="new" class="btn btn-secondary">Guardar y crear otra</button>
                @endunless
                <a href="{{ route('admin.decks.show', $deck) }}" class="btn btn-ghost">Cancelar</a>
            </div>
        </div>
    </form>
</x-layouts.admin>
