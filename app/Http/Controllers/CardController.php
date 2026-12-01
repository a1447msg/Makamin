<?php

namespace App\Http\Controllers;

use App\Models\ObservationCard;
use App\Models\Registration;
use App\Models\RoleCard;
use App\Services\ObservationCardService;
use App\Support\Access;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** بطاقة ملاحظة الأداء: المشرف يملؤها، والمستفيد يراها ويضيف رأيه. */
class CardController extends Controller
{
    public function __construct(private ObservationCardService $svc)
    {
    }

    public function mine(Request $request)
    {
        $cards = ObservationCard::with('evaluator:id,name', 'role:id,name')->where('subject_id', $request->user()->id)->latest('evaluated_on')->get();

        return Inertia::render('Journey/Cards', ['cards' => $cards->map(fn ($c) => ['id' => $c->id, 'task' => $c->task_title, 'on' => $c->evaluated_on->toDateString(), 'evaluator' => $c->evaluator->name, 'next_step' => $c->next_step,
            'opinion' => $c->beneficiary_opinion, 'compare' => $this->svc->compare($c)]), 'scale' => ObservationCardService::SCALE]);
    }

    public function opinion(Request $request, ObservationCard $card)
    {
        abort_unless($card->subject_id === $request->user()->id, 403);
        $d = $request->validate(['opinion' => 'required|string|min:10|max:1500']);
        $card->update(['beneficiary_opinion' => trim(strip_tags($d['opinion'])), 'beneficiary_opinion_at' => now()]);

        return back()->with('success', 'سُجّل رأيك على البطاقة.');
    }

    private function myCase(Request $request, int $id): Registration
    {
        $reg = Registration::with('user', 'club')->findOrFail($id);
        abort_unless(Access::isMentorOf($request->user(), $reg), 403, 'هذه الحالة غير مسندة إليك.');

        return $reg;
    }

    public function create(Request $request, int $id)
    {
        $reg = $this->myCase($request, $id);
        $v = $this->svc->version();

        return Inertia::render('Mentor/Card', [
            'reg' => ['id' => $reg->id, 'name' => $reg->user->name], 'items' => $v->items->map(fn ($i) => ['id' => $i->id, 'position' => $i->position, 'text' => $i->text]),
            'scale' => ObservationCardService::SCALE, 'instructions' => $v->config['instructions'] ?? '', 'roles' => RoleCard::orderBy('position')->get(['id', 'name']),
            'previous' => ObservationCard::where('subject_id', $reg->user_id)->latest('evaluated_on')->get(['id', 'task_title', 'evaluated_on']),
        ]);
    }

    public function store(Request $request, int $id)
    {
        $reg = $this->myCase($request, $id);
        $d = $request->validate(['task_title' => 'required|string|max:200', 'evaluated_on' => 'required|date|before_or_equal:today', 'role_card_id' => 'nullable|exists:role_cards,id', 'next_step' => 'nullable|string|max:1000', 'ratings' => 'required|array']);
        try {
            $this->svc->create($request->user(), $reg->user, $d, $reg);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('mentor.case', $reg->id)->with('success', 'حُفظت بطاقة الملاحظة.');
    }
}
