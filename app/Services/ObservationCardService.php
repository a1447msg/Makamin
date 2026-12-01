<?php

namespace App\Services;

use App\Models\Instrument;
use App\Models\ObservationCard;
use App\Models\Registration;
use App\Models\RoleCard;
use App\Models\User;
use App\Support\Audit;

/**
 * بطاقة ملاحظة الأداء والاستعداد للدور: يملؤها مشرف/مقيم بعد مهمة فعلية.
 * لا رقم شاملًا؛ «غير ملاحظ» لا يتحول إلى صفر؛ كل تقييم له شاهد.
 */
class ObservationCardService
{
    public const SCALE = [1 => 'يحتاج دعمًا كبيرًا', 2 => 'يؤدي بمساندة', 3 => 'يؤدي باستقلال مناسب', 4 => 'يؤدي بجودة واستقلال واضحين'];

    public function __construct(private TrackEngine $tracks)
    {
    }

    public function version()
    {
        return Instrument::where('key', 'makamin-performance-card')->firstOrFail()->currentVersion()->with('items')->firstOrFail();
    }

    public function create(User $evaluator, User $subject, array $data, ?Registration $reg = null): ObservationCard
    {
        $v = $this->version();
        $ratings = [];
        $rated = 0;
        foreach ($v->items as $item) {
            $r = $data['ratings'][$item->id] ?? [];
            $score = $r['score'] ?? null;
            $score = ($score === '' || $score === 'na' || $score === null) ? null : (int) $score;
            $evidence = trim(strip_tags((string) ($r['evidence'] ?? '')));
            if ($score !== null) {
                if ($score < 1 || $score > 4) {
                    throw new \InvalidArgumentException("تقييم غير صالح للبند {$item->position}.");
                }
                if (mb_strlen($evidence) < 10) {
                    throw new \InvalidArgumentException("البند {$item->position}: اكتب الشاهد المرتبط بالتقييم (10 أحرف على الأقل).");
                }
                $rated++;
            }
            $ratings[$item->id] = ['score' => $score, 'evidence' => $evidence]; // null = غير ملاحظ
        }
        if ($rated === 0) {
            throw new \InvalidArgumentException('قيّم بندًا واحدًا على الأقل مع شاهده.');
        }
        $card = ObservationCard::create([
            'subject_id' => $subject->id, 'evaluator_id' => $evaluator->id, 'registration_id' => $reg?->id, 'club_id' => $reg?->club_id,
            'role_card_id' => $data['role_card_id'] ?? null, 'instrument_version_id' => $v->id, 'task_title' => strip_tags($data['task_title']),
            'evaluated_on' => $data['evaluated_on'], 'ratings' => $ratings, 'next_step' => isset($data['next_step']) ? strip_tags($data['next_step']) : null,
        ]);
        Audit::log($evaluator, 'observation_card.create', $card, ['subject' => $subject->id], $reg?->club_id);
        $this->tracks->onEvent($subject);

        return $card;
    }

    /** مقارنة البنود ذات الصلة بمتطلبات الدور، دون رقم إجمالي. */
    public function compare(ObservationCard $card): array
    {
        $v = $card->version()->with('items')->first() ?? $this->version();
        $role = $card->role;
        $required = collect($role?->observation_items ?? []);
        $rows = [];
        foreach ($v->items as $item) {
            $r = $card->ratings[$item->id] ?? ['score' => null, 'evidence' => ''];
            $isReq = $required->contains($item->position);
            $status = $r['score'] === null ? 'not_observed' : ($r['score'] >= 3 ? 'meets' : 'needs_training');
            $rows[] = ['position' => $item->position, 'text' => $item->text, 'score' => $r['score'], 'label' => $r['score'] ? self::SCALE[$r['score']] : 'غير ملاحظ', 'evidence' => $r['evidence'], 'required_for_role' => $isReq, 'status' => $status];
        }
        $reqRows = collect($rows)->where('required_for_role', true);

        return [
            'rows' => $rows,
            'role' => $role?->name,
            'summary' => $role ? [
                'meets' => $reqRows->where('status', 'meets')->pluck('position')->values()->all(),
                'needs_training' => $reqRows->where('status', 'needs_training')->pluck('position')->values()->all(),
                'not_observed' => $reqRows->where('status', 'not_observed')->pluck('position')->values()->all(),
            ] : null,
            'note' => 'لا يُنتج رقم شامل. «غير ملاحظ» غير متاح وليس صفرًا؛ ابحث عن فرصة ملاحظة إن لزم.',
        ];
    }
}
