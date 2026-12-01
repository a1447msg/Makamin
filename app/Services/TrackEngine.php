<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\RequirementCompletion;
use App\Models\Stage;
use App\Models\StageRequirement;
use App\Models\Track;
use App\Models\TrackVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * محرك المسارات: الفتح وفق الشروط الفعلية، وكشف الدورات والتعارضات، ونشر النسخ دون تغيير سجلات السابقين.
 */
class TrackEngine
{
    public const REQ_TYPES = ['lesson', 'quiz', 'task', 'instrument', 'external_result', 'observation', 'reflection', 'plan', 'review', 'role_trial'];

    /** @return string[] */
    public function validateVersion(TrackVersion $v): array
    {
        $errors = [];
        $stages = $v->stages()->with(['requirements', 'prerequisites'])->get();
        $ids = $stages->pluck('id')->all();
        $graph = [];
        foreach ($stages as $s) {
            $graph[$s->id] = $s->prerequisites->pluck('id')->all();
            if (in_array($s->id, $graph[$s->id], true)) {
                $errors[] = "المرحلة «{$s->name}» تعتمد على نفسها.";
            }
            foreach ($graph[$s->id] as $p) {
                if (! in_array($p, $ids, true)) {
                    $errors[] = "المرحلة «{$s->name}» تعتمد على مرحلة من نسخة أخرى.";
                }
            }
            foreach ($s->requirements as $r) {
                if (! in_array($r->type, self::REQ_TYPES, true)) {
                    $errors[] = "متطلب غير معروف في المرحلة «{$s->name}».";
                }
            }
            if ($s->requirements->where('required', true)->isEmpty()) {
                $errors[] = "المرحلة «{$s->name}» بلا متطلب إلزامي.";
            }
        }
        if ($this->hasCycle($graph)) {
            $errors[] = 'يوجد تعارض أو دورة منطقية بين شروط المراحل (مرحلة تنتظر مرحلة تنتظرها).';
        }

        return array_values(array_unique($errors));
    }

    /** @param array<int,int[]> $graph */
    public function hasCycle(array $graph): bool
    {
        $state = [];
        $visit = function ($n) use (&$visit, &$state, $graph) {
            if (($state[$n] ?? 0) === 1) {
                return true;
            }
            if (($state[$n] ?? 0) === 2) {
                return false;
            }
            $state[$n] = 1;
            foreach ($graph[$n] ?? [] as $m) {
                if ($visit($m)) {
                    return true;
                }
            }
            $state[$n] = 2;

            return false;
        };
        foreach (array_keys($graph) as $n) {
            if ($visit($n)) {
                return true;
            }
        }

        return false;
    }

    /** يُنشئ مسودة نسخة جديدة منسوخة من النسخة الحالية (أو فارغة). */
    public function createDraft(Track $track, ?int $userId = null): TrackVersion
    {
        return DB::transaction(function () use ($track) {
            $existing = TrackVersion::where('track_id', $track->id)->where('status', 'draft')->first();
            if ($existing) {
                return $existing;
            }
            $next = (TrackVersion::where('track_id', $track->id)->max('version') ?? 0) + 1;
            $src = $track->current_version_id ? TrackVersion::with('stages.requirements', 'stages.prerequisites')->find($track->current_version_id) : null;
            $draft = TrackVersion::create(['track_id' => $track->id, 'version' => $next, 'status' => 'draft', 'config' => $src?->config]);
            if ($src) {
                $map = [];
                foreach ($src->stages as $s) {
                    $n = Stage::create(['track_version_id' => $draft->id, 'position' => $s->position, 'key' => $s->key, 'name' => $s->name, 'description' => $s->description, 'due_days' => $s->due_days]);
                    $map[$s->id] = $n->id;
                    foreach ($s->requirements as $r) {
                        StageRequirement::create(['stage_id' => $n->id, 'type' => $r->type, 'ref_key' => $r->ref_key, 'title' => $r->title, 'params' => $r->params, 'required' => $r->required, 'position' => $r->position]);
                    }
                }
                foreach ($src->stages as $s) {
                    foreach ($s->prerequisites as $p) {
                        DB::table('stage_prerequisites')->insert(['stage_id' => $map[$s->id], 'requires_stage_id' => $map[$p->id]]);
                    }
                }
            }

            return $draft;
        });
    }

    /** ينشر المسودة: تصبح النسخة الحالية. السجلات القديمة تبقى على نسخها. */
    public function publish(TrackVersion $draft, User $by): TrackVersion
    {
        $errors = $this->validateVersion($draft);
        if ($errors) {
            throw new \DomainException(implode(' | ', $errors));
        }

        return DB::transaction(function () use ($draft, $by) {
            TrackVersion::where('track_id', $draft->track_id)->where('status', 'published')->update(['status' => 'archived']);
            $draft->update(['status' => 'published', 'published_at' => now(), 'published_by' => $by->id]);
            Track::where('id', $draft->track_id)->update(['current_version_id' => $draft->id]);

            return $draft->refresh();
        });
    }

    /** أثر الترحيل قبل تطبيقه: كم تسجيلًا على نسخ أقدم وكم متطلبًا سيتأثر. */
    public function migrationPreview(TrackVersion $target): array
    {
        $regs = Registration::where('track_version_id', '!=', $target->id)
            ->whereIn('track_version_id', TrackVersion::where('track_id', $target->track_id)->pluck('id'))
            ->whereNotIn('status', ['completed', 'withdrawn', 'followup_done'])->get();
        $targetReqs = StageRequirement::whereIn('stage_id', $target->stages()->pluck('id'))->get();
        $lost = 0;
        $kept = 0;
        foreach ($regs as $reg) {
            foreach ($reg->completions()->with('requirement')->get() as $c) {
                $match = $targetReqs->first(fn ($r) => $r->type === $c->requirement->type && $r->ref_key === $c->requirement->ref_key);
                $match ? $kept++ : $lost++;
            }
        }

        return ['registrations' => $regs->count(), 'completions_kept' => $kept, 'completions_not_carried' => $lost];
    }

    public function migrate(TrackVersion $target, User $by): int
    {
        $count = 0;
        $targetReqs = StageRequirement::whereIn('stage_id', $target->stages()->pluck('id'))->get();
        $regs = Registration::where('track_version_id', '!=', $target->id)
            ->whereIn('track_version_id', TrackVersion::where('track_id', $target->track_id)->pluck('id'))
            ->whereNotIn('status', ['completed', 'withdrawn', 'followup_done'])->get();
        DB::transaction(function () use ($regs, $targetReqs, $target, &$count) {
            foreach ($regs as $reg) {
                $old = $reg->completions()->with('requirement')->get();
                $reg->completions()->delete();
                $reg->update(['track_version_id' => $target->id]);
                foreach ($old as $c) {
                    $m = $targetReqs->first(fn ($r) => $r->type === $c->requirement->type && $r->ref_key === $c->requirement->ref_key);
                    if ($m) {
                        RequirementCompletion::create(['registration_id' => $reg->id, 'requirement_id' => $m->id, 'source_type' => $c->source_type, 'source_id' => $c->source_id, 'completed_at' => $c->completed_at]);
                    }
                }
                $count++;
            }
        });
        \App\Support\Audit::log($by, 'track.migrate', $target, ['registrations' => $count]);

        return $count;
    }

    /**
     * حالة الرحلة: لكل مرحلة (مفتوحة/مقفلة وسبب القفل)، وما أُنجز وما بقي والإجراء التالي.
     */
    public function progress(Registration $reg): array
    {
        $version = $reg->trackVersion()->first();
        $stages = $version->stages()->with(['requirements', 'prerequisites'])->get();
        $done = $reg->completions()->pluck('requirement_id')->flip();
        $exempt = $reg->exemptions()->pluck('requirement_id')->flip();
        $stageDone = [];
        foreach ($stages as $s) {
            $req = $s->requirements->where('required', true);
            $stageDone[$s->id] = $req->isNotEmpty() && $req->every(fn ($r) => isset($done[$r->id]) || isset($exempt[$r->id]));
        }
        $out = [];
        $next = null;
        $start = $reg->cohort?->starts_on ?? $reg->created_at;
        foreach ($stages as $s) {
            $blockers = $s->prerequisites->filter(fn ($p) => empty($stageDone[$p->id]))->pluck('name')->all();
            $unlocked = empty($blockers);
            $reqs = $s->requirements->map(fn ($r) => [
                'id' => $r->id, 'type' => $r->type, 'ref_key' => $r->ref_key, 'title' => $r->title, 'required' => (bool) $r->required,
                'done' => isset($done[$r->id]), 'exempt' => isset($exempt[$r->id]),
            ])->values()->all();
            $row = [
                'id' => $s->id, 'key' => $s->key, 'name' => $s->name, 'description' => $s->description,
                'unlocked' => $unlocked, 'complete' => $stageDone[$s->id],
                'locked_reason' => $unlocked ? null : 'تُفتح بعد إكمال: '.implode('، ', $blockers),
                'due_on' => $s->due_days ? \Illuminate\Support\Carbon::parse($start)->addDays($s->due_days)->toDateString() : null,
                'requirements' => $reqs,
            ];
            if ($unlocked && ! $stageDone[$s->id] && ! $next) {
                $pending = collect($reqs)->first(fn ($r) => $r['required'] && ! $r['done'] && ! $r['exempt']);
                $next = $pending ? ['stage' => $s->name, 'requirement' => $pending] : null;
            }
            $out[] = $row;
        }
        $required = collect($out)->flatMap(fn ($s) => $s['requirements'])->where('required', true);
        $finished = $required->filter(fn ($r) => $r['done'] || $r['exempt'])->count();

        return [
            'stages' => $out,
            'done' => $finished,
            'total' => $required->count(),
            'remaining' => $required->count() - $finished,
            'percent' => $required->count() ? (int) round($finished / $required->count() * 100) : 0,
            'complete' => $required->count() > 0 && $finished === $required->count(),
            'next' => $next,
        ];
    }

    public function stageUnlocked(Registration $reg, StageRequirement $req): bool
    {
        $p = $this->progress($reg);
        foreach ($p['stages'] as $s) {
            if ($s['id'] === $req->stage_id) {
                return $s['unlocked'];
            }
        }

        return false;
    }

    /** يسجل إكمال متطلب إن كانت مرحلته مفتوحة. idempotent. */
    public function complete(Registration $reg, StageRequirement $req, ?string $sourceType = null, ?int $sourceId = null): bool
    {
        if (! $this->stageUnlocked($reg, $req)) {
            return false;
        }
        $row = RequirementCompletion::firstOrCreate(
            ['registration_id' => $reg->id, 'requirement_id' => $req->id],
            ['source_type' => $sourceType, 'source_id' => $sourceId, 'completed_at' => now()]
        );
        $this->refreshStatus($reg->refresh());

        return $row->wasRecentlyCreated;
    }

    /** حدث على مستوى المستخدم: كل التسجيلات النشطة التي تطلب (type, ref_key). */
    public function onEvent(User $user, string $type, ?string $refKey, ?string $sourceType = null, ?int $sourceId = null, ?callable $filter = null): int
    {
        $n = 0;
        $regs = Registration::where('user_id', $user->id)->whereIn('status', ['accepted', 'in_progress', 'needs_completion', 'awaiting_mentor', 'role_trial'])->get();
        foreach ($regs as $reg) {
            $reqs = StageRequirement::whereIn('stage_id', $reg->trackVersion->stages()->pluck('id'))
                ->where('type', $type)->when($refKey, fn ($q) => $q->where('ref_key', $refKey))->get()
                ->filter($filter ?? fn () => true);
            foreach ($reqs as $r) {
                $this->complete($reg, $r, $sourceType, $sourceId) && $n++;
            }
            if ($reg->status === 'accepted') {
                $reg->update(['status' => 'in_progress']);
            }
        }

        return $n;
    }

    public function refreshStatus(Registration $reg): void
    {
        if (in_array($reg->status, ['withdrawn', 'completed', 'followup_done'], true)) {
            return;
        }
        $p = $this->progress($reg);
        if ($p['complete']) {
            $reg->update(['status' => 'completed', 'completed_at' => now()]);
            app(AutomationEngine::class)->dispatch('journey.completed', $reg->user, ['registration_id' => $reg->id, 'club_id' => $reg->club_id]);
        } elseif ($reg->status === 'accepted' && $p['done'] > 0) {
            $reg->update(['status' => 'in_progress']);
        }
    }
}
