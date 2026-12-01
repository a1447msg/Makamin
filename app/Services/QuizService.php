<?php

namespace App\Services;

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

    public function submit(User $user, Quiz $quiz, array $answers, string $idempotencyKey, ?Registration $reg = null): QuizAttempt
    {
        if ($existing = QuizAttempt::where('idempotency_key', $idempotencyKey)->first()) {
            return $existing;
        }
        abort_unless($quiz->status === 'published', 422, 'الاختبار غير منشور.');
        if ($quiz->max_attempts) {
            abort_if(QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->count() >= $quiz->max_attempts, 422, 'بلغت الحد الأقصى للمحاولات.');
        }
        $questions = $quiz->questions;
        $score = 0;
        $max = 0;
        $snapshot = [];
        foreach ($questions as $q) {
            $given = $answers[$q->id] ?? $answers[(string) $q->id] ?? null;
            $ok = $given !== null && (string) $given === (string) $q->correct_key;
            $max += $q->points;
            $score += $ok ? $q->points : 0;
            $snapshot[] = ['id' => $q->id, 'text' => $q->text, 'options' => $q->options, 'correct_key' => $q->correct_key, 'explanation' => $q->explanation, 'source' => $q->source, 'given' => $given, 'correct' => $ok, 'points' => $q->points];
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
