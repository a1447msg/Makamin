<?php

namespace App\Services;

use App\Models\BankQuestion;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/** اختبار المعرفة: إجابات صحيحة ودرجة نجاح. مستقل عن المقياس والمسابقة. */
class QuizService
{
    public function __construct(private TrackEngine $tracks)
    {
    }

    /** سحب متوازن من بنك الأسئلة: توزيع دوري على الدروس ثم خلط. */
    public function draw(Quiz $quiz)
    {
        $n = (int) ($quiz->pick_count ?: 10);
        $pool = BankQuestion::where('status', 'published')
            ->when($quiz->pool_lessons, fn ($q, $l) => $q->whereIn('lesson_key', $l))->get();
        $groups = $pool->groupBy('lesson_key')->map(fn ($g) => $g->shuffle()->values())->shuffle()->values();
        $picked = collect();
        while ($picked->count() < $n && $groups->sum(fn ($g) => $g->count()) > 0) {
            foreach ($groups as $i => $g) {
                if ($picked->count() >= $n) {
                    break;
                }
                if ($item = $g->shift()) {
                    $picked->push($item);
                    $groups[$i] = $g;
                }
            }
        }

        return $picked->shuffle()->values();
    }

    public function token(Quiz $quiz, $questions): string
    {
        return encrypt(['quiz' => $quiz->id, 'ids' => $questions->pluck('id')->all(), 'exp' => now()->addHours(3)->timestamp]);
    }

    /** أسئلة المحاولة: من السحب الموقّع (بنك) أو من أسئلة الاختبار الثابتة. */
    private function questionsFor(Quiz $quiz, ?string $drawToken)
    {
        if ($quiz->mode !== 'bank') {
            return $quiz->questions->map(fn ($q) => (object) ['id' => $q->id, 'text' => $q->text, 'options' => $q->options, 'correct_key' => $q->correct_key, 'explanation' => $q->explanation, 'source' => $q->source, 'points' => $q->points, 'lesson_key' => null]);
        }
        try {
            $d = decrypt((string) $drawToken);
        } catch (\Throwable) {
            abort(422, 'انتهت جلسة الاختبار؛ أعد فتحه.');
        }
        abort_unless(($d['quiz'] ?? 0) === $quiz->id && ($d['exp'] ?? 0) > now()->timestamp, 422, 'انتهت جلسة الاختبار؛ أعد فتحه.');
        $rows = BankQuestion::whereIn('id', $d['ids'])->get()->keyBy('id');

        return collect($d['ids'])->map(fn ($id) => $rows[$id] ?? null)->filter()->map(fn ($q) => (object) ['id' => $q->id, 'text' => $q->text, 'options' => $q->options, 'correct_key' => $q->correct_key, 'explanation' => $q->explanation, 'source' => $q->source, 'points' => 1, 'lesson_key' => $q->lesson_key])->values();
    }

    /** وضع التدريب: يفسر فورًا ولا يُسجَّل ولا يُكمل متطلبًا. */
    public function practiceCheck(int $questionId, string $answer): array
    {
        $q = BankQuestion::where('status', 'published')->findOrFail($questionId);

        return ['correct' => $q->correct_key === $answer, 'correct_key' => $q->correct_key, 'explanation' => $q->explanation, 'lesson_key' => $q->lesson_key];
    }

    public function submit(User $user, Quiz $quiz, array $answers, string $idempotencyKey, ?Registration $reg = null, ?string $drawToken = null): QuizAttempt
    {
        if ($existing = QuizAttempt::where('idempotency_key', $idempotencyKey)->first()) {
            return $existing;
        }
        abort_unless($quiz->status === 'published', 422, 'الاختبار غير منشور.');
        if ($quiz->max_attempts) {
            abort_if(QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->count() >= $quiz->max_attempts, 422, 'بلغت الحد الأقصى للمحاولات.');
        }
        $questions = $this->questionsFor($quiz, $drawToken);
        abort_if($questions->isEmpty(), 422, 'لا أسئلة لهذا الاختبار.');
        $score = 0;
        $max = 0;
        $snapshot = [];
        foreach ($questions as $q) {
            $given = $answers[$q->id] ?? $answers[(string) $q->id] ?? null;
            $ok = $given !== null && (string) $given === (string) $q->correct_key;
            $max += $q->points;
            $score += $ok ? $q->points : 0;
            $snapshot[] = ['id' => $q->id, 'text' => $q->text, 'options' => $q->options, 'correct_key' => $q->correct_key, 'explanation' => $q->explanation, 'source' => $q->source, 'lesson_key' => $q->lesson_key ?? null, 'given' => $given, 'correct' => $ok, 'points' => $q->points];
        }
        $percent = $max ? (int) floor($score / $max * 100) : 0;
        try {
            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id, 'user_id' => $user->id, 'registration_id' => $reg?->id, 'idempotency_key' => $idempotencyKey,
                'answers' => $answers, 'snapshot' => $snapshot, 'score' => $score, 'max_score' => $max, 'percent' => $percent,
                'pass_percent' => $quiz->pass_percent, 'passed' => $percent >= $quiz->pass_percent, 'submitted_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return QuizAttempt::where('idempotency_key', $idempotencyKey)->firstOrFail();
        }
        if ($attempt->passed) {
            $this->tracks->onEvent($user, 'quiz', $quiz->key, 'quiz_attempt', $attempt->id);
        }

        return $attempt;
    }
}
