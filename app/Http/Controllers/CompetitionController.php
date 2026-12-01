<?php

namespace App\Http\Controllers;

use App\Models\CompetitionChallenge;
use App\Models\CompetitionEntry;
use App\Models\Competition;
use App\Models\PointLedger;
use App\Models\PrivateFile;
use App\Models\UserBadge;
use App\Services\CompetitionService;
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

            return ['id' => $c->id, 'title' => $c->title, 'rules' => $c->rules, 'ends_at' => $c->ends_at?->toDateString(), 'max_attempts' => $c->max_attempts, 'tiebreak' => $c->tiebreak,
                'leaderboard' => $c->leaderboard_enabled ? $points->leaderboard($c->id, $c->tiebreak) : null,
                'challenges' => $c->challenges->map(fn ($ch) => ['id' => $ch->id, 'title' => $ch->title, 'description' => $ch->description, 'instructions' => $ch->instructions, 'points' => $ch->points, 'rubric' => $ch->rubric,
                    'entry' => ($e = $mine[$ch->id] ?? null) ? ['status' => $e->status, 'body' => $e->body, 'score' => $e->score, 'rubric_scores' => $e->rubric_scores, 'feedback' => $e->feedback, 'file' => $e->file ? ['name' => $e->file->original_name, 'url' => FileController::tempUrl($e->file)] : null] : null])];
        });

        return Inertia::render('Journey/Competitions', [
            'competitions' => $comps,
            'my_points' => (int) PointLedger::where('user_id', $u->id)->sum('points'),
            'badges' => UserBadge::with('badge')->where('user_id', $u->id)->get()->map(fn ($b) => ['name' => $b->badge->name, 'category' => $b->badge->category, 'basis' => $b->basis]),
            'note' => 'النقاط والشارات للتحفيز فقط، ولا تغير نتيجة المقياس ولا تمنح أولوية تعيين إداري. لا يظهر الترتيب إلا للموافقين وغير القاصرين.',
        ]);
    }

    /** تسليم تحدٍّ: وصف + دليل اختياري؛ يُقيَّم بمعيار معلن. */
    public function submit(Request $request, CompetitionChallenge $challenge, CompetitionService $svc)
    {
        $d = $request->validate(['body' => 'required|string|min:30|max:4000', 'file_id' => 'nullable|integer'], ['body.min' => 'اكتب وصفًا لما فعلت وما تعلمته (30 حرفًا على الأقل).']);
        $svc->submit($request->user(), $challenge, $d['body'], $d['file_id'] ?? null);

        return back()->with('success', 'سُلّم التحدي وبانتظار التقييم بالمعيار المعلن.');
    }
}
