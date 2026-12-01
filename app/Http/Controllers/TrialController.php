<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\RoleTrial;
use App\Models\RoleTrialFollowup;
use App\Services\AutomationEngine;
use App\Services\TrackEngine;
use App\Support\Audit;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** تجاربي: يوافق صاحب الدور أو يعتذر؛ لا تبدأ التجربة دون موافقته. */
class TrialController extends Controller
{
    public function index(Request $request)
    {
        $trials = RoleTrial::with('card', 'followups')->where('user_id', $request->user()->id)->latest('id')->get();

        return Inertia::render('Journey/Trials', ['trials' => $trials->map(fn ($t) => [
            'id' => $t->id, 'role' => $t->card->name, 'purpose' => $t->card->purpose, 'duties' => $t->card->duties, 'outputs' => $t->card->outputs, 'success_criteria' => $t->success_criteria,
            'starts_on' => $t->starts_on?->toDateString(), 'ends_on' => $t->ends_on?->toDateString(), 'status' => $t->status, 'label' => $t->readiness_label, 'reason' => $t->decision_reason,
            'support' => $t->card->support, 'followups' => $t->followups->sortBy('day')->values()->map(fn ($f) => ['day' => $f->day, 'due_on' => $f->due_on->toDateString(), 'done' => (bool) $f->completed_at]),
        ]), 'note' => 'إتمام الرحلة أو تجربة الدور لا يساوي تعيينًا إداريًا؛ التثبيت قرار بشري بعد المتابعة.']);
    }

    public function respond(Request $request, RoleTrial $trial, TrackEngine $tracks)
    {
        abort_unless($trial->user_id === $request->user()->id && $trial->status === 'consent_pending', 403);
        $d = $request->validate(['accept' => 'required|boolean']);
        if (! $d['accept']) {
            $trial->update(['status' => 'declined']);
            Audit::log($request->user(), 'role_trial.decline', $trial, [], $trial->club_id);

            return back()->with('success', 'سُجل اعتذارك.');
        }
        $trial->update(['status' => 'in_progress', 'beneficiary_consent_at' => now()]);
        foreach ([30, 60, 90] as $day) {
            RoleTrialFollowup::firstOrCreate(['role_trial_id' => $trial->id, 'day' => $day], ['due_on' => ($trial->starts_on ?? now())->copy()->addDays($day)->toDateString()]);
        }
        Registration::where('id', $trial->registration_id)->whereIn('status', ['completed', 'in_progress'])->update(['status' => 'role_trial']);
        $tracks->onEvent($request->user(), 'role_trial', null, 'role_trial', $trial->id);
        app(AutomationEngine::class)->dispatch('role_trial.started', $request->user(), ['club_id' => $trial->club_id, 'ref_id' => $trial->id, 'role_trial_id' => $trial->id, 'registration_id' => $trial->registration_id]);
        Audit::log($request->user(), 'role_trial.accept', $trial, [], $trial->club_id);

        return back()->with('success', 'بدأت تجربة الدور. بالتوفيق!');
    }
}
