<x-layouts.app title="De mí para ti">
    @php
        $her = \App\Support\Love::herName(auth()->user());
        $tabs = ['cartas' => 'Cartas ✉️', 'logros' => 'Logros y vales 🎁', 'notas' => 'Notas guardadas 💌'];
        $unlockedRewards = $rewards->filter(fn ($r) => $achieved->has($r->unlock_milestone));
    @endphp

    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-rose-50 via-white to-turq-50 p-6 ring-1 ring-rose-100 sm:p-8">
        <p class="font-hand text-2xl text-rose-500">Para {{ $her }},</p>
        <h1 class="mt-1 text-2xl font-bold text-navy-900 sm:text-3xl">De mí para ti</h1>
        <p class="mt-2 max-w-2xl text-slate-600">
            Aquí guardo cartas, notas y premios para acompañarte mientras te preparas. Algunas cartas puedes abrirlas cuando las necesites;
            otras se abren solas cuando logras algo. — {{ \App\Support\Love::hisName() }}
        </p>
    </div>

    <nav class="mt-6 flex flex-wrap gap-1 rounded-xl bg-white p-1 text-sm shadow-sm ring-1 ring-slate-200 sm:inline-flex" aria-label="Secciones">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('foryou.index', ['ver' => $key]) }}" @class(['rounded-lg px-4 py-2 font-medium', 'bg-rose-500 text-white' => $tab === $key, 'text-slate-600 hover:bg-rose-50' => $tab !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Cartas --}}
    @if ($tab === 'cartas')
        @if ($letters->isEmpty())
            <div class="card mt-6 p-10 text-center text-slate-500">Todavía no hay cartas… pero pronto 💗</div>
        @else
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($letters as $letter)
                    @php
                        $unlocked = $letter->isFree() || $achieved->has($letter->unlock_milestone);
                        $wasOpened = $opened->has($letter->id);
                        $key = $letter->unlock_milestone;
                        $target = $key ? \App\Support\Milestones::ALL[$key][2] : null;
                        $value = $key ? min($progress[$key] ?? 0, $target) : null;
                    @endphp
                    <article @class(['keep-light envelope flex min-h-56 flex-col rounded-2xl bg-gradient-to-br p-5 shadow-sm ring-1', $letter->colorClasses(), 'opacity-80 grayscale-[35%]' => ! $unlocked])>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-3xl" aria-hidden="true">{{ $unlocked ? ($wasOpened ? '💌' : '✉️') : '🔒' }}</span>
                            @if ($unlocked && ! $wasOpened)
                                <span class="rounded-full bg-white/70 px-2 py-0.5 text-[11px] font-semibold">¡Sin abrir!</span>
                            @elseif ($wasOpened)
                                <span class="text-[11px] opacity-70">Abierta {{ \Illuminate\Support\Carbon::parse($opened[$letter->id])->translatedFormat('j M') }}</span>
                            @endif
                        </div>
                        <h2 class="font-hand mt-4 text-3xl leading-tight">{{ $letter->title }}</h2>
                        <div class="mt-auto pt-5">
                            @if ($unlocked)
                                <a href="{{ route('foryou.letter', $letter) }}" class="btn w-full bg-white/80 text-current hover:bg-white" data-hearts>{{ $wasOpened ? 'Volver a leer' : 'Abrir carta' }}</a>
                            @else
                                <p class="text-xs font-medium">Se abre cuando consigas: <strong>{{ \App\Support\Milestones::label($key) }}</strong></p>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/60">
                                    <div class="h-full rounded-full bg-current opacity-60" style="width: {{ $target ? round($value * 100 / $target) : 0 }}%"></div>
                                </div>
                                <p class="mt-1 text-[11px] opacity-75">{{ \App\Support\Milestones::ALL[$key][1] }} · {{ $value }}/{{ $target }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Logros y vales --}}
    @if ($tab === 'logros')
        @if ($rewards->isNotEmpty())
            <h2 class="mt-8 text-lg font-bold text-navy-900">Tus vales</h2>
            <p class="text-sm text-slate-500">Desbloqueados {{ $unlockedRewards->count() }} de {{ $rewards->count() }}. Cuando canjees uno, {{ \App\Support\Love::hisName() }} lo verá en su panel.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($rewards as $reward)
                    @php
                        $unlocked = $achieved->has($reward->unlock_milestone);
                        $r = $redeemed->get($reward->id);
                    @endphp
                    <div @class(['relative overflow-hidden rounded-2xl border-2 border-dashed p-5', 'border-amber-300 bg-amber-50' => $unlocked && ! $r, 'border-emerald-300 bg-emerald-50' => (bool) $r, 'border-slate-200 bg-white opacity-70' => ! $unlocked])>
                        <div class="flex items-start gap-3">
                            <span class="text-3xl" aria-hidden="true">{{ $unlocked ? $reward->emoji : '🔒' }}</span>
                            <div class="min-w-0">
                                <p class="font-bold text-navy-900">{{ $reward->title }}</p>
                                @if ($reward->description)<p class="mt-0.5 text-sm text-slate-600">{{ $reward->description }}</p>@endif
                                <p class="mt-2 text-xs text-slate-500">Logro: {{ \App\Support\Milestones::label($reward->unlock_milestone) }}</p>
                            </div>
                        </div>
                        <div class="mt-4">
                            @if ($r)
                                <p class="text-sm font-semibold text-emerald-700">
                                    {{ $r->fulfilled_at ? '✓ Cumplido el '.$r->fulfilled_at->translatedFormat('j \d\e F') : '✓ Canjeado · pendiente de cumplir' }}
                                </p>
                            @elseif ($unlocked)
                                <form method="POST" action="{{ route('foryou.redeem', $reward) }}">
                                    @csrf
                                    <button class="btn w-full bg-amber-500 text-white hover:bg-amber-600" data-hearts>Canjear vale</button>
                                </form>
                            @else
                                <p class="text-xs text-slate-500">Aún bloqueado</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <h2 class="mt-10 text-lg font-bold text-navy-900">Tus logros</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (\App\Support\Milestones::ALL as $key => [$name, $desc, $target])
                @php
                    $done = $achieved->has($key);
                    $value = min($progress[$key] ?? 0, $target);
                @endphp
                <div @class(['card flex items-center gap-4 p-4', 'ring-rose-200!' => $done])>
                    <span @class(['flex size-11 shrink-0 items-center justify-center rounded-full text-xl', 'bg-rose-100' => $done, 'bg-slate-100 grayscale' => ! $done]) aria-hidden="true">{{ $done ? '🏅' : '🎯' }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-navy-900">{{ $name }} @if ($done)<span class="text-xs font-normal text-rose-600">· {{ \Illuminate\Support\Carbon::parse($achieved[$key])->translatedFormat('j M Y') }}</span>@endif</p>
                        <p class="text-xs text-slate-500">{{ $desc }}</p>
                        @unless ($done)
                            <div class="mt-2 flex items-center gap-2">
                                <x-progress :value="$target ? round($value * 100 / $target) : 0" color="bg-rose-400" class="flex-1" />
                                <span class="text-[11px] text-slate-500">{{ $value }}/{{ $target }}</span>
                            </div>
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Notas guardadas --}}
    @if ($tab === 'notas')
        @if ($notes->isEmpty())
            <div class="card mt-6 p-10 text-center text-slate-500">Aquí se irán guardando las notas que te aparezcan mientras estudias 💌</div>
        @else
            <div class="mt-6 columns-1 gap-4 sm:columns-2 lg:columns-3">
                @foreach ($notes as $view)
                    <div class="mb-4 break-inside-avoid rounded-2xl bg-white p-5 shadow-sm ring-1 ring-rose-100">
                        <p class="font-hand text-xl leading-snug whitespace-pre-line text-slate-800">{{ $view->note->message }}</p>
                        <p class="mt-3 text-xs text-slate-400">{{ $view->note->triggerLabel() }} · {{ $view->created_at->translatedFormat('j M Y') }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($cheers->isNotEmpty())
            <h2 class="mt-8 text-lg font-bold text-navy-900">Cuando pediste ánimos</h2>
            <div class="mt-3 space-y-3">
                @foreach ($cheers as $c)
                    <div class="card p-4 text-sm">
                        <p class="text-xs text-slate-400">{{ $c->created_at->translatedFormat('j M Y, H:i') }}</p>
                        @if ($c->message)<p class="mt-1 text-slate-600">Tú: «{{ $c->message }}»</p>@endif
                        @if ($c->reply)
                            <p class="font-hand mt-2 text-xl text-rose-700">{{ $c->reply }}</p>
                        @else
                            <p class="mt-2 text-xs text-slate-400">Esperando respuesta…</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</x-layouts.app>
