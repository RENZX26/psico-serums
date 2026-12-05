<x-layouts.admin title="Personalizar" heading="Para ella 💗">
    @include('admin.love._nav')

    <form method="POST" action="{{ route('admin.love.settings.save') }}" enctype="multipart/form-data" class="card max-w-3xl space-y-5 p-6">
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="her_nickname" class="label">Cómo la saludas</label>
                <input id="her_nickname" name="her_nickname" value="{{ old('her_nickname', $values['her_nickname']) }}" class="input" placeholder="Ej.: mi amor, Cami, princesa…">
                <p class="help">Aparece en «Buenos días, …» y en las cartas. Puedes poner varios separados por comas: cambia cada día.</p>
            </div>
            <div>
                <label for="his_name" class="label">Tu nombre</label>
                <input id="his_name" name="his_name" value="{{ old('his_name', $values['his_name']) }}" class="input" placeholder="Ej.: Diego">
            </div>
        </div>
        <div>
            <label for="signature" class="label">Firma de tus notas y cartas</label>
            <input id="signature" name="signature" value="{{ old('signature', $values['signature']) }}" class="input" placeholder="Con todo mi amor, Diego">
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="together_since" class="label">Juntos desde <span class="font-normal text-slate-400">(opcional)</span></label>
                <input id="together_since" name="together_since" type="date" value="{{ old('together_since', $values['together_since']) }}" class="input">
                <p class="help">Muestra «N días juntos» en su inicio.</p>
                <x-input-error field="together_since" />
            </div>
            <div>
                <label for="partner_user_id" class="label">Su cuenta</label>
                <select id="partner_user_id" name="partner_user_id" class="input">
                    <option value="">La primera cuenta de estudiante</option>
                    @foreach ($students as $s)
                        <option value="{{ $s->id }}" @selected(old('partner_user_id', $values['partner_user_id']) == $s->id)>{{ $s->name }} ({{ $s->email }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="exam_promise" class="label">Tu promesa para después del examen <span class="font-normal text-slate-400">(opcional)</span></label>
            <input id="exam_promise" name="exam_promise" value="{{ old('exam_promise', $values['exam_promise']) }}" class="input" placeholder="Ej.: nos vamos de viaje a la playa 🏖️">
            <p class="help">Se muestra junto a la cuenta regresiva de su examen (ella pone la fecha en su perfil).</p>
        </div>
        <div>
            <label for="cheer_reply" class="label">Lo que ve cuando pide ánimos <span class="font-normal text-slate-400">(opcional)</span></label>
            <input id="cheer_reply" name="cheer_reply" value="{{ old('cheer_reply', $values['cheer_reply']) }}" class="input" placeholder="Ya me llegó tu mensaje, amor. Mientras te respondo: puedes con esto 💗">
            <p class="help">Aparece apenas envía «Necesito ánimos», mientras le respondes.</p>
        </div>

        <fieldset class="rounded-xl border border-rose-200 p-4">
            <legend class="px-1 text-sm font-medium text-rose-700">Foto de ustedes</legend>
            @if ($hasPhoto)
                <div class="flex items-center gap-4">
                    <img src="{{ route('foryou.photo') }}" alt="Foto actual" class="size-20 rounded-full object-cover ring-4 ring-rose-200">
                    <label class="flex items-center gap-2 text-sm text-rose-700"><input type="checkbox" name="remove_photo" value="1" class="size-4 rounded border-slate-300"> Quitar foto</label>
                </div>
            @endif
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                   class="mt-3 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-rose-500 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
            <p class="help">JPG, PNG o WebP, máximo 6 MB. Se guarda en privado y solo se ve con sesión iniciada.</p>
            <x-input-error field="photo" />
        </fieldset>

        <label class="flex items-start gap-2 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
            <input type="checkbox" name="registration_open" value="1" @checked($registrationOpen) class="mt-0.5 size-4 rounded border-slate-300 text-turq-600">
            <span><strong>Registro abierto.</strong> Se cierra solo en cuanto ella crea su cuenta, para que nadie más pueda registrarse. Márcalo de nuevo solo si necesitas que alguien vuelva a registrarse.</span>
        </label>

        <button class="btn bg-rose-500 text-white hover:bg-rose-600">Guardar</button>
    </form>
</x-layouts.admin>
