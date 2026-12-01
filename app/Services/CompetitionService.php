<?php

namespace App\Services;

use App\Models\CompetitionChallenge;
use App\Models\CompetitionEntry;
use App\Models\PrivateFile;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * مسابقات: تسليم دليل ← تقييم بمعيار معلن ← نقاط (سجل مستقل) ← شارات.
 * النقاط للتحدي فقط ولا تغير المقياس ولا تمنح أولوية تعيين.
 */
class CompetitionService
{
    public function __construct(private PointService $points)
    {
    }

    public function submit(User $user, CompetitionChallenge $ch, string $body, ?int $fileId): CompetitionEntry
    {
        $c = $ch->competition;
        abort_unless($c->status === 'open' && (! $c->starts_at || $c->starts_at->isPast()) && (! $c->ends_at || $c->ends_at->isFuture()), 422, 'المسابقة غير مفتوحة الآن.');
        if ($fileId) {
            abort_unless(PrivateFile::where('id', $fileId)->where('owner_id', $user->id)->exists(), 422);
        }
        $entry = CompetitionEntry::where('challenge_id', $ch->id)->where('user_id', $user->id)->first();
        if ($entry && in_array($entry->status, ['pending', 'approved'], true)) {
            abort(422, 'سلّمت هذا التحدي من قبل.'); // منع التكرار؛ يُعاد التسليم فقط عند طلب التعديل
        }
        $data = ['competition_id' => $c->id, 'body' => strip_tags($body), 'file_id' => $fileId ?: $entry?->file_id, 'status' => 'pending', 'feedback' => $entry?->feedback];

        return $entry ? tap($entry)->update($data) : CompetitionEntry::create($data + ['challenge_id' => $ch->id, 'user_id' => $user->id]);
    }

    /** يقيّم المقيّم بالمعيار: score = مجموع درجات المعيار المقصوصة بسقف كل بند. */
    public function review(CompetitionEntry $entry, array $rubricScores, string $feedback, string $decision, User $by): CompetitionEntry
    {
        $criteria = collect($entry->challenge->rubric ?? []);
        $clean = [];
        foreach ($criteria as $c) {
            $clean[$c['key']] = max(0, min((int) $c['max'], (int) ($rubricScores[$c['key']] ?? 0)));
        }
        $score = array_sum($clean);
        DB::transaction(function () use ($entry, $clean, $score, $feedback, $decision, $by) {
            $entry->update([
                'rubric_scores' => $clean, 'score' => $score, 'feedback' => strip_tags($feedback), 'reviewed_by' => $by->id, 'reviewed_at' => now(),
                'status' => $decision === 'needs_changes' ? 'needs_changes' : 'approved',
            ]);
            if ($decision !== 'needs_changes') {
                $this->points->award($entry->user, $score, 'تحدي: '.$entry->challenge->title, 'entry:'.$entry->id, $entry->competition_id);
            }
        });
        Audit::log($by, 'entry.review', $entry, ['score' => $score, 'decision' => $decision]);

        return $entry->refresh();
    }
}
