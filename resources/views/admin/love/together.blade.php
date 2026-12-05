<x-layouts.admin title="Para ella" heading="Para ella 💗">
    @include('admin.love._nav')

    @if (! $partner)
        <div class="card p-8 text-center">
            <p class="font-medium text-navy-900">Todavía no hay una cuenta de estudiante.</p>
            <p class="mt-1 text-sm text-slate-500">Cuando ella cree su cuenta desde «Crear cuenta» (con el registro abierto en Personalizar), verás aquí cómo va.</p>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <section class="card p-6 lg:col-span-2">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-lg font-bold text-navy-900">Cómo va {{ \App\Support\Love::herName($partner) }}</h2>
                    <p class="text-xs text-slate-500">Última actividad: {{ $partner->last_active_at?->diffForHumans() ?? 'aún no entra' }}</p>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Hoy</dt><dd class="text-2xl font-extrabold text-navy-900">{{ $today }}</dd><dd class="text-xs text-slate-500">{{ $todayCorrect }} correctas</dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Esta semana</dt><dd class="text-2xl font-extrabold text-navy-900">{{ $weekly['count'] }}<span class="text-sm text-slate-400">/{{ $weekly['goal'] }}</span></dd><dd class="text-xs text-slate-500">meta semanal</dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Racha</dt><dd class="text-2xl font-extrabold text-navy-900">{{ $streak }}</dd><dd class="text-xs text-slate-500">días seguidos</dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Aciertos</dt><dd class="text-2xl font-extrabold text-navy-900">{{ $totals['accuracy'] !== null ? $totals['accuracy'].' %' : '—' }}</dd><dd class="text-xs text-slate-500">{{ $totals['answered'] }} respuestas</dd></div>
                </dl>
                <p class="mt-4 text-sm text-slate-600">
                    @if ($lastSimulation) Último simulacro: <strong>{{ $lastSimulation->percent() }} %</strong> ({{ $lastSimulation->submitted_at->diffForHumans() }}). @endif
                    Errores sin reforzar: <strong>{{ $notebook }}</strong>.
                </p>
                @if ($recommendations->isNotEmpty())
                    <h3 class="mt-5 text-sm font-semibold text-navy-900">Lo que su plan le sugiere esta semana</h3>
                    <ul class="mt-2 space-y-1 text-sm text-slate-600">
                        @foreach ($recommendations as $rec)<li>• {{ $rec->title }}</li>@endforeach
                    </ul>
                    <p class="mt-2 text-xs text-slate-400">Idea: escríbele una nota de «ánimo» o «logro» pensando en esto.</p>
                @endif
            </section>

            <section class="card p-6">
                <h2 class="font-bold text-navy-900">Logros recientes</h2>
                @forelse ($milestones as $m)
                    <p class="mt-3 text-sm"><span aria-hidden="true">🏅</span> {{ \App\Support\Milestones::label($m->milestone) }} <span class="text-xs text-slate-400">· {{ $m->achieved_at->diffForHumans() }}</span></p>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Aún sin logros.</p>
                @endforelse

                <h2 class="mt-6 font-bold text-navy-900">Vales canjeados</h2>
                @forelse ($redemptions as $red)
                    <div class="mt-3 flex items-center justify-between gap-2 text-sm">
                        <span>{{ $red->reward?->emoji }} {{ $red->reward?->title }} <span class="block text-xs text-slate-400">{{ $red->redeemed_at->diffForHumans() }}</span></span>
                        <form method="POST" action="{{ route('admin.love.fulfill', $red) }}">
                            @csrf
                            <button @class(['btn btn-sm', 'btn-secondary' => ! $red->fulfilled_at, 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $red->fulfilled_at])>{{ $red->fulfilled_at ? '✓ Cumplido' : 'Marcar cumplido' }}</button>
                        </form>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Todavía no canjea ninguno.</p>
                @endforelse
            </section>
        </div>
    @endif

    <section class="mt-8">
        <h2 class="text-lg font-bold text-navy-900">Cuando te pidió ánimos</h2>
        <div class="mt-3 space-y-3">
            @forelse ($cheers as $c)
                <div @class(['card p-5', 'ring-2 ring-rose-300' => ! $c->replied_at])>
                    <p class="text-xs text-slate-400">{{ $c->user?->name }} · {{ $c->created_at->translatedFormat('j M Y, H:i') }} ({{ $c->created_at->diffForHumans() }})</p>
                    <p class="mt-1 text-slate-800">{{ $c->message ?: 'Pidió ánimos (sin mensaje).' }}</p>
                    @if ($c->replied_at)
                        <p class="font-hand mt-3 text-xl text-rose-700">{{ $c->reply }}</p>
                        <p class="text-xs text-slate-400">Respondiste {{ $c->replied_at->diffForHumans() }}{{ $c->reply_seen_at ? ' · ella ya lo leyó' : '' }}</p>
                    @else
                        <form method="POST" action="{{ route('admin.love.reply', $c) }}" class="mt-3">
                            @csrf
                            <textarea name="reply" rows="2" required class="input" placeholder="Escríbele algo bonito…"></textarea>
                            <div class="mt-2 flex justify-end"><button class="btn bg-rose-500 text-white hover:bg-rose-600">Responder 💗</button></div>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Todavía no te ha pedido ánimos. Cuando lo haga aparecerá aquí.</p>
            @endforelse
        </div>
    </section>
</x-layouts.admin>
