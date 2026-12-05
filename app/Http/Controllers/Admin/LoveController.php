<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\CheerMessage;
use App\Models\Letter;
use App\Models\LoveNote;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserMilestone;
use App\Support\Love;
use App\Support\Milestones;
use App\Support\StudentStats;
use App\Support\StudyPlanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Panel «Para ella»: personalización, notas, cartas, vales y cómo va.
 */
class LoveController extends Controller
{
    /* ---------------------------- Cómo va ella ---------------------------- */

    public function together(): View
    {
        $partner = Love::partner();
        $data = ['partner' => $partner];

        if ($partner) {
            $stats = new StudentStats($partner);
            $data += [
                'totals' => $stats->totals(),
                'weekly' => $stats->weekly(),
                'streak' => $stats->streak(),
                'today' => $partner->answers()->where('created_at', '>=', today())->count(),
                'todayCorrect' => $partner->answers()->where('created_at', '>=', today())->where('is_correct', true)->count(),
                'lastSimulation' => $partner->simulationAttempts()->finished()->latest('submitted_at')->first(),
                'notebook' => $partner->errorNotebook()->whereNull('reinforced_at')->count(),
                'recommendations' => (new StudyPlanner($partner))->recommendations()->take(3),
                'milestones' => UserMilestone::where('user_id', $partner->id)->latest('achieved_at')->limit(6)->get(),
                'redemptions' => RewardRedemption::where('user_id', $partner->id)->with('reward')->latest('redeemed_at')->get(),
            ];
        }

        $data['cheers'] = CheerMessage::with('user')->latest('id')->limit(30)->get();

        return view('admin.love.together', $data);
    }

    public function reply(Request $request, CheerMessage $cheer): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'max:2000']], [], ['reply' => 'respuesta']);
        $cheer->update(['reply' => $data['reply'], 'replied_at' => now(), 'reply_seen_at' => null]);

        return back()->with('success', 'Respuesta enviada. La verá en su inicio 💗');
    }

    public function fulfill(RewardRedemption $redemption): RedirectResponse
    {
        $redemption->update(['fulfilled_at' => $redemption->fulfilled_at ? null : now()]);

        return back()->with('success', $redemption->fulfilled_at ? 'Vale marcado como cumplido.' : 'Vale marcado como pendiente.');
    }

    /* ---------------------------- Personalizar ---------------------------- */

    public function settings(): View
    {
        return view('admin.love.settings', [
            'values' => [
                'her_nickname' => Setting::get('her_nickname'),
                'his_name' => Setting::get('his_name'),
                'signature' => Setting::get('signature'),
                'exam_promise' => Setting::get('exam_promise'),
                'cheer_reply' => Setting::get('cheer_reply'),
                'together_since' => Setting::get('together_since'),
                'partner_user_id' => Setting::get('partner_user_id'),
            ],
            'registrationOpen' => Love::registrationOpen(),
            'hasPhoto' => Love::hasPhoto(),
            'students' => User::where('role', '!=', Role::Admin->value)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'her_nickname' => ['nullable', 'string', 'max:60'],
            'his_name' => ['nullable', 'string', 'max:60'],
            'signature' => ['nullable', 'string', 'max:120'],
            'exam_promise' => ['nullable', 'string', 'max:300'],
            'cheer_reply' => ['nullable', 'string', 'max:300'],
            'together_since' => ['nullable', 'date', 'before_or_equal:today'],
            'partner_user_id' => ['nullable', 'exists:users,id'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], [], [
            'her_nickname' => 'su nombre o apodo', 'his_name' => 'tu nombre', 'signature' => 'firma',
            'exam_promise' => 'promesa', 'cheer_reply' => 'mensaje de ánimo', 'together_since' => 'fecha', 'photo' => 'foto',
        ]);

        $photo = $request->file('photo');
        unset($data['photo']);
        $data['registration_open'] = $request->boolean('registration_open') ? '1' : '0';
        Setting::put($data);

        if ($photo) {
            if ($old = Setting::get('photo_path')) {
                Storage::disk(config('serums.private_disk'))->delete($old);
            }
            $path = $photo->storeAs('love', 'foto-'.now()->timestamp.'.'.$photo->extension(), config('serums.private_disk'));
            Setting::put(['photo_path' => $path]);
        }
        if ($request->boolean('remove_photo') && ($old = Setting::get('photo_path'))) {
            Storage::disk(config('serums.private_disk'))->delete($old);
            Setting::put(['photo_path' => null]);
        }

        return back()->with('success', 'Guardado 💗');
    }

    /* ---------------------------- Notas de amor ---------------------------- */

    public function notes(Request $request): View
    {
        $trigger = $request->query('tipo');

        return view('admin.love.notes', [
            'notes' => LoveNote::withCount('views')
                ->when(array_key_exists((string) $trigger, LoveNote::TRIGGERS), fn ($q) => $q->where('trigger', $trigger))
                ->orderBy('trigger')->latest('id')->get(),
            'trigger' => $trigger,
            'counts' => LoveNote::query()->select('trigger')->selectRaw('COUNT(*) as total')->groupBy('trigger')->pluck('total', 'trigger'),
            'editing' => $request->filled('editar') ? LoveNote::find($request->query('editar')) : null,
        ]);
    }

    public function saveNote(Request $request, ?LoveNote $note = null): RedirectResponse
    {
        $data = $request->validate([
            'trigger' => ['required', Rule::in(array_keys(LoveNote::TRIGGERS))],
            'message' => ['required', 'string', 'max:1500'],
            'day' => ['nullable', 'required_if:trigger,fecha', 'integer', 'min:1', 'max:31'],
            'month' => ['nullable', 'required_if:trigger,fecha', 'integer', 'min:1', 'max:12'],
        ], ['day.required_if' => 'Elige el día de la fecha especial.', 'month.required_if' => 'Elige el mes de la fecha especial.'], ['message' => 'mensaje']);

        if ($data['trigger'] !== 'fecha') {
            $data['day'] = $data['month'] = null;
        }
        $data['is_active'] = $request->boolean('is_active', true);

        $note && $note->exists ? $note->update($data) : LoveNote::create($data);

        return redirect()->route('admin.love.notes', ['tipo' => $data['trigger']])->with('success', 'Nota guardada 💌');
    }

    public function deleteNote(LoveNote $note): RedirectResponse
    {
        $note->delete();

        return back()->with('success', 'Nota eliminada.');
    }

    /* ------------------------------- Cartas ------------------------------- */

    public function letters(Request $request): View
    {
        return view('admin.love.letters', [
            'letters' => Letter::orderBy('sort_order')->orderBy('id')->get(),
            'editing' => $request->filled('editar') ? Letter::find($request->query('editar')) : null,
            'milestones' => Milestones::options(),
            'opens' => \Illuminate\Support\Facades\DB::table('letter_opens')->pluck('opened_at', 'letter_id'),
        ]);
    }

    public function saveLetter(Request $request, ?Letter $letter = null): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:10000'],
            'unlock_milestone' => ['nullable', Rule::in(array_keys(Milestones::ALL))],
            'color' => ['required', Rule::in(array_keys(Letter::COLORS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
        ], [], ['title' => 'título', 'body' => 'carta', 'unlock_milestone' => 'cuándo se abre', 'image' => 'foto o GIF']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', true);
        unset($data['image']);

        $letter = $letter && $letter->exists ? tap($letter)->update($data) : Letter::create($data);

        $image = $request->file('image');
        if ($image || $request->boolean('remove_image')) {
            if ($letter->image_path) {
                Storage::disk(config('serums.private_disk'))->delete($letter->image_path);
            }
            // Se guarda el archivo tal cual: un GIF conserva su animación.
            $path = $image?->storeAs('love/cartas', 'carta-'.$letter->id.'-'.now()->timestamp.'.'.$image->extension(), config('serums.private_disk'));
            $letter->forceFill(['image_path' => $path])->save();
        }

        return redirect()->route('admin.love.letters')->with('success', 'Carta guardada ✉️');
    }

    public function deleteLetter(Letter $letter): RedirectResponse
    {
        if ($letter->image_path) {
            Storage::disk(config('serums.private_disk'))->delete($letter->image_path);
        }
        $letter->delete();

        return back()->with('success', 'Carta eliminada.');
    }

    /* -------------------------------- Vales ------------------------------- */

    public function rewards(Request $request): View
    {
        return view('admin.love.rewards', [
            'rewards' => Reward::withCount('redemptions')->orderBy('sort_order')->orderBy('id')->get(),
            'editing' => $request->filled('editar') ? Reward::find($request->query('editar')) : null,
            'milestones' => Milestones::options(),
        ]);
    }

    public function saveReward(Request $request, ?Reward $reward = null): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'emoji' => ['nullable', 'string', 'max:16'],
            'unlock_milestone' => ['required', Rule::in(array_keys(Milestones::ALL))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['title' => 'título', 'unlock_milestone' => 'logro']);
        $data['emoji'] = ($data['emoji'] ?? null) ?: '🎁';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', true);

        $reward && $reward->exists ? $reward->update($data) : Reward::create($data);

        return redirect()->route('admin.love.rewards')->with('success', 'Vale guardado 🎁');
    }

    public function deleteReward(Reward $reward): RedirectResponse
    {
        $reward->delete();

        return back()->with('success', 'Vale eliminado.');
    }
}
