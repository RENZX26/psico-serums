<x-layouts.app :title="$letter->title">
    <div class="mx-auto max-w-2xl" data-hearts-on-load>
        <a href="{{ route('foryou.index') }}" class="text-sm font-medium text-slate-500 hover:text-navy-900">← De mí para ti</a>

        <article class="keep-light love-pop relative mt-4 overflow-hidden rounded-3xl bg-[#fffdf8] p-8 shadow-xl ring-1 ring-rose-100 sm:p-12">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-2 bg-gradient-to-r from-rose-400 via-pink-400 to-turq-400"></div>
            <p class="font-hand text-xl text-rose-400">{{ $letter->title }}</p>
            <p class="font-hand mt-2 text-3xl text-navy-900">{{ \App\Support\Love::herName(auth()->user()) }}:</p>
            <div class="font-hand mt-6 text-2xl leading-relaxed whitespace-pre-line text-slate-800">{{ $letter->body }}</div>
            @if ($letter->hasImage())
                <figure class="mt-8 flex justify-center">
                    <img src="{{ route('foryou.letter.image', $letter) }}" alt="Una imagen para ti" class="max-h-[28rem] w-auto rotate-1 rounded-2xl bg-white p-2 shadow-lg ring-1 ring-rose-100">
                </figure>
            @endif
            <p class="font-hand mt-10 text-right text-2xl text-rose-600">{{ \App\Support\Love::signature() }}</p>
            <p class="mt-1 text-right text-2xl" aria-hidden="true">💗</p>
        </article>

        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('foryou.index') }}" class="btn btn-secondary">Ver otras cartas</a>
            <a href="{{ route('practice.start') }}" class="btn btn-accent">Seguir estudiando</a>
        </div>
    </div>
</x-layouts.app>
