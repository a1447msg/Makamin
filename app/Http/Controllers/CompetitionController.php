<?php

namespace App\Http\Controllers;

use App\Models\Badge;
use App\Models\Competition;
use App\Models\CompetitionChallenge;
use App\Models\CompetitionEntry;
use App\Models\PointLedger;
use App\Models\UserBadge;
use App\Services\PointService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CompetitionController extends Controller
{
    public function index(Request $request, PointService $points)
    {
        $u = $request->user();
        $comps = Competition::with('challenges')->where('status', 'open')->get()->map(function ($c) use ($u, $points) {
            $mine = CompetitionEntry::where('user_id', $u->id)->whereIn('challenge_id', $c->challenges->pluck('id'))->get()->keyBy('challenge_id');

            return ['id' => $c->id, 'title' => $c->title, 'rules' => $c->rules, 'ends_at' => $c->ends_at?->toDateString(), 'max_attempts' => $c->max_attempts, 'leaderboard' => $c->leaderboard_enabled ? $points->leaderboard($c->id, $c->tiebreak) : null,
                'challenges' => $c->challenges->map(fn ($ch) => ['id' => $ch->id, 'title' => $ch->title, 'description' => $ch->description, 'points' => $ch->points, 'entry_status' => $mine[$ch->id]->status ?? null])];
        });

        return Inertia::render('Journey/Competitions', [
            'competitions' => $comps,
            'my_points' => (int) PointLedger::where('user_id', $u->id)->sum('points'),
            'badges' => UserBadge::with('badge')->where('user_id', $u->id)->get()->map(fn ($b) => ['name' => $b->badge->name, 'category' => $b->badge->category, 'basis' => $b->basis]),
            'note' => 'النقاط والشارات للتحفيز فقط، ولا تغير نتيجة المقياس ولا تمنح أولوية تعيين إداري. لا يظهر الترتيب إلا للموافقين وغير القاصرين.',
        ]);
    }

    public function enter(Request $request, CompetitionChallenge $challenge)
    {
        $u = $request->user();
        $comp = $challenge->competition;
        abort_unless($comp->status === 'open' && (! $comp->starts_at || $comp->starts_at->isPast()) && (! $comp->ends_at || $comp->ends_at->isFuture()), 422, 'المسابقة غير مفتوحة.');
        $d = $request->validate(['evidence' => 'nullable|string|max:2000|required_if:requires,1']);
        $evidenceRequired = $challenge->requires_evidence_review;
        abort_if($evidenceRequired && blank($d['evidence'] ?? null), 422, 'هذا التحدي يتطلب دليلًا.');
        // منع التكرار: مشاركة واحدة لكل تحدٍ
        $entry = CompetitionEntry::firstOrCreate(['challenge_id' => $challenge->id, 'user_id' => $u->id], ['competition_id' => $comp->id, 'evidence' => isset($d['evidence']) ? strip_tags($d['evidence']) : null, 'status' => $evidenceRequired ? 'pending' : 'approved']);
        if ($entry->wasRecentlyCreated && ! $evidenceRequired) {
            app(PointService::class)->award($u, $challenge->points, 'تحدي: '.$challenge->title, 'entry:'.$entry->id, $comp->id);
        }

        return back()->with('success', $evidenceRequired ? 'أُرسلت مشاركتك لمراجعة الدليل.' : 'سُجلت مشاركتك.');
    }
}
