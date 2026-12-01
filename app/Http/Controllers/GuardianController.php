<?php

namespace App\Http\Controllers;

use App\Models\GuardianLink;
use App\Models\Registration;
use App\Services\TrackEngine;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** ولي الأمر: ارتباط موثق بقاصر، ويرى تقدم الرحلة فقط (لا إجابات ولا ملاحظات خاصة). */
class GuardianController extends Controller
{
    public function home(Request $request, TrackEngine $te)
    {
        $links = GuardianLink::with('minor')->where('guardian_id', $request->user()->id)->where('status', 'verified')->get();

        return Inertia::render('Guardian/Home', ['children' => $links->map(function ($l) use ($te) {
            $reg = Registration::where('user_id', $l->minor_id)->latest('id')->first();
            $p = $reg && ! in_array($reg->status, ['incomplete', 'pending_review'], true) ? $te->progress($reg) : null;

            return ['name' => $l->minor->name, 'status' => $reg ? JourneyController::STATUS[$reg->status] : 'لا يوجد تسجيل', 'percent' => $p['percent'] ?? null, 'done' => $p['done'] ?? null, 'total' => $p['total'] ?? null];
        }), 'note' => 'يعرض هذا الملخص تقدم الرحلة فقط وفق سياسة الجمعية. النتائج والملاحظات الخاصة غير معروضة.']);
    }
}
