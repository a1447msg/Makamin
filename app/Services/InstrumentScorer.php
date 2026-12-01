<?php

namespace App\Services;

use App\Models\InstrumentVersion;

/**
 * تصحيح حتمي على الخادم. لا ينتج نسب ذكاء ولا احتمالات نجاح ولا معاملات صدق أو ثبات؛
 * يعيد الدرجات الخام كما تعرفها الأداة مع الحد الأقصى الممكن فقط.
 *
 * scoring_key:
 *   mode = choice : choice[<position>][<optionKey>] = { <dimension>: points }
 *   mode = likert : option keys أعداد 1..scale_max، والبعد من item.dimension، والعكس من item.reverse
 *   weights[<position>] = وزن البند (افتراضي 1)
 * rules: min_answered_ratio (0..1)، tie_policy: report_tie | needs_review | first_listed
 */
class InstrumentScorer
{
    /** @param array<int|string,string> $answers itemId => optionKey */
    public function validateAnswers(InstrumentVersion $v, array $answers): array
    {
        $errors = [];
        $items = $v->items->keyBy('id');
        foreach ($answers as $id => $opt) {
            $item = $items->get((int) $id);
            if (! $item) {
                $errors[$id] = 'بند غير موجود في هذه النسخة.';
                continue;
            }
            $valid = collect($item->options)->pluck('key')->map('strval')->all();
            if (! in_array((string) $opt, $valid, true)) {
                $errors[$id] = 'خيار غير صالح.';
            }
        }

        return $errors;
    }

    public function score(InstrumentVersion $v, array $answers): array
    {
        $key = $v->scoring_key ?? [];
        $rules = $v->rules ?? [];
        $dims = collect($v->dimensions ?? [])->pluck('key')->all();
        $mode = $key['mode'] ?? 'choice';
        $scaleMax = (int) ($key['scale_max'] ?? 5);
        $scores = array_fill_keys($dims, 0);
        $max = array_fill_keys($dims, 0);
        $answered = 0;
        $counts = array_fill_keys($dims, 0);
        $items = $v->items;

        foreach ($items as $item) {
            $given = $answers[$item->id] ?? $answers[(string) $item->id] ?? null;
            if ($given === null || $given === '') {
                continue;
            }
            $answered++;
            $w = (float) ($key['weights'][(string) $item->position] ?? 1);
            if ($mode === 'likert') {
                $val = (int) $given;
                $pts = $item->reverse ? ($scaleMax + 1 - $val) : $val;
                $d = $item->dimension;
                if ($d !== null) {
                    $scores[$d] = ($scores[$d] ?? 0) + $pts * $w;
                    $max[$d] = ($max[$d] ?? 0) + $scaleMax * $w;
                    $counts[$d] = ($counts[$d] ?? 0) + 1;
                }
            } else {
                $map = $key['choice'][(string) $item->position] ?? [];
                foreach ($map as $optKey => $byDim) {
                    foreach ($byDim as $d => $p) {
                        $max[$d] = ($max[$d] ?? 0) + 0; // تأكيد وجود المفتاح
                    }
                }
                $perDimMax = [];
                foreach ($map as $byDim) {
                    foreach ($byDim as $d => $p) {
                        $perDimMax[$d] = max($perDimMax[$d] ?? 0, $p * $w);
                    }
                }
                foreach ($perDimMax as $d => $m) {
                    $max[$d] = ($max[$d] ?? 0) + $m;
                }
                foreach (($map[(string) $given] ?? []) as $d => $p) {
                    $scores[$d] = ($scores[$d] ?? 0) + $p * $w;
                }
            }
        }

        $total = $items->count();
        $ratio = $total ? $answered / $total : 0;
        $min = (float) ($rules['min_answered_ratio'] ?? 1.0);
        $status = $answered === $total ? 'complete' : ($ratio >= $min ? 'partial' : 'insufficient');

        $result = [
            'status' => $status,
            'answered' => $answered,
            'total' => $total,
            'scores' => $scores,
            'counts' => $counts,
            'means' => [],
            'mode' => $rules['result_mode'] ?? 'rank',
            'max_possible' => $max,
            'ranking' => [],
            'top' => null,
            'tie' => [],
            'needs_review' => false,
            'interpretation' => [],
        ];
        if ($status === 'insufficient') {
            $result['needs_review'] = true;

            return $result;
        }

        foreach ($dims as $d) {
            $result['means'][$d] = ($counts[$d] ?? 0) > 0 ? round($scores[$d] / $counts[$d], 2) : null;
        }
        $order = array_flip($dims);
        $ranking = $dims;
        usort($ranking, fn ($a, $b) => [$scores[$b], $order[$a]] <=> [$scores[$a], $order[$b]]);
        $result['ranking'] = $ranking;
        if (in_array($rules['result_mode'] ?? 'rank', ['mean', 'sum'], true)) {
            // قراءة وصفية للمجالات بلا تصنيف قطعي ولا فائز
            $result['needs_review'] = $status !== 'complete';

            return $result;
        }
        $topScore = $scores[$ranking[0]] ?? 0;
        $tied = array_values(array_filter($dims, fn ($d) => $scores[$d] === $topScore));
        $policy = $rules['tie_policy'] ?? 'report_tie';
        if ($topScore <= 0) {
            $result['needs_review'] = true;
        } elseif (count($tied) > 1) {
            $result['tie'] = $tied;
            if ($policy === 'first_listed') {
                $result['top'] = $ranking[0];
            } elseif ($policy === 'needs_review') {
                $result['needs_review'] = true;
            }
        } else {
            $result['top'] = $ranking[0];
        }
        if ($status === 'partial') {
            $result['needs_review'] = true; // النتيجة الجزئية تحتاج مراجعة قبل الاعتماد
        }
        foreach (($rules['interpretation'] ?? []) as $d => $text) {
            if ($d === $result['top'] || in_array($d, $result['tie'], true)) {
                $result['interpretation'][$d] = $text;
            }
        }

        return $result;
    }
}
