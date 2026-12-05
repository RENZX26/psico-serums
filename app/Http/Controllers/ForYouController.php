<?php

namespace App\Http\Controllers;

use App\Models\CheerMessage;
use App\Models\Letter;
use App\Models\LoveNoteView;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\Setting;
use App\Support\Love;
use App\Support\Milestones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * «De mí para ti»: cartas, logros, vales y notas guardadas.
 */
class ForYouController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(Love::enabledFor($user), 404);

        $milestones = new Milestones($user);
        $milestones->check();
        $achieved = $milestones->achieved();
        $progress = $milestones->progress();
        $opened = DB::table('letter_opens')->where('user_id', $user->id)->pluck('opened_at', 'letter_id');
        $redeemed = RewardRedemption::where('user_id', $user->id)->get()->keyBy('reward_id');

        return view('foryou.index', [
            'tab' => in_array($request->query('ver'), ['cartas', 'logros', 'notas'], true) ? $request->query('ver') : 'cartas',
            'letters' => Letter::active()->get(),
            'opened' => $opened,
            'achieved' => $achieved,
            'progress' => $progress,
            'rewards' => Reward::active()->get(),
            'redeemed' => $redeemed,
            'notes' => LoveNoteView::where('user_id', $user->id)->with('note')->latest('id')->get()
                ->filter(fn ($v) => $v->note)->unique('love_note_id')->take(60),
            'cheers' => CheerMessage::where('user_id', $user->id)->latest('id')->limit(10)->get(),
        ]);
    }

    /** Abre (o vuelve a leer) una carta, si ya está desbloqueada. */
    public function letter(Request $request, Letter $letter): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless(Love::enabledFor($user) && $letter->is_active, 404);

        if (! (new Milestones($user))->has($letter->unlock_milestone)) {
            return redirect()->route('foryou.index')
                ->with('info', 'Esta carta todavía está sellada. Se abre cuando consigas: '.Milestones::label($letter->unlock_milestone).'.');
        }

        DB::table('letter_opens')->insertOrIgnore(['user_id' => $user->id, 'letter_id' => $letter->id, 'opened_at' => now()]);

        return view('foryou.letter', ['letter' => $letter]);
    }

    public function redeem(Request $request, Reward $reward): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Love::enabledFor($user) && $reward->is_active, 404);

        if (! (new Milestones($user))->has($reward->unlock_milestone)) {
            return back()->with('error', 'Este vale aún no está desbloqueado.');
        }

        RewardRedemption::firstOrCreate(['user_id' => $user->id, 'reward_id' => $reward->id], ['redeemed_at' => now()]);

        return back()->with('success', '¡Vale canjeado! '.Love::hisName().' ya lo sabe 💗');
    }

    /** «Necesito ánimos»: le llega a él en su panel. */
    public function cheer(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Love::enabledFor($user), 404);

        $data = $request->validate(['message' => ['nullable', 'string', 'max:1000']]);
        CheerMessage::create(['user_id' => $user->id, 'message' => $data['message'] ?? null]);

        return back()->with('success', Setting::get('cheer_reply')
            ?: 'Se lo hice saber a '.Love::hisName().'. Mientras tanto, recuerda: puedes con esto 💗');
    }

    /** Marca como vistas las respuestas de ánimo que ella ya leyó. */
    public function seen(Request $request): RedirectResponse
    {
        CheerMessage::where('user_id', $request->user()->id)->whereNotNull('replied_at')->whereNull('reply_seen_at')->update(['reply_seen_at' => now()]);

        return back();
    }

    /** Foto de los dos (almacenamiento privado, solo con sesión). */
    /** Foto o GIF de una carta: lo ve el administrador, o ella cuando la carta ya se puede abrir. */
    public function letterImage(Request $request, Letter $letter): StreamedResponse
    {
        $user = $request->user();
        abort_unless($letter->hasImage(), 404);
        if (! $user->isAdmin()) {
            abort_unless(Love::enabledFor($user) && $letter->is_active && (new Milestones($user))->has($letter->unlock_milestone), 404);
        }

        return Storage::disk(config('serums.private_disk'))->response($letter->image_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function photo(): StreamedResponse
    {
        abort_unless(Love::hasPhoto(), 404);

        return Storage::disk(config('serums.private_disk'))->response(Setting::get('photo_path'), null, ['Cache-Control' => 'private, max-age=3600']);
    }
}
