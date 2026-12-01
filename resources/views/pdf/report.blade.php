<html dir="rtl" lang="ar"><head><meta charset="utf-8"><style>
body{font-family:xbriyaz;color:#172B28;direction:rtl;font-size:11pt}
h1{color:#0B4B40;font-size:22pt;margin:0}h2{color:#0B4B40;border-bottom:2px solid #C58A2D;padding-bottom:3px;font-size:14pt;margin-top:16px}
.tag{font-size:8.5pt;padding:1px 6px;border:1px solid #0C8B72;color:#0B4B40}
.ai{border-color:#8A5A12;color:#8A5A12}.pr{border-color:#0B4B40}.pf{border-color:#0C8B72}
table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:4px;text-align:right;font-size:10pt}
.na{color:#777}.limits{background:#F6F3EB;padding:8px;font-size:9.5pt}
</style></head><body>
<h1>بطاقة مكامن — تقرير الاكتشاف</h1>
<div>{{ config('makamin.association') }} | {{ config('makamin.name') }}</div>
<h2>البيانات</h2>
<p>الاسم: {{ $d['person']['certificate_name'] ?: $d['person']['name'] }}<br>
المسار: {{ $d['track'] ? $d['track']['name'].' (الإصدار '.$d['track']['version'].')' : 'غير متوفر' }}<br>
حالة الرحلة: {{ $d['track']['status'] ?? 'غير متوفر' }}</p>
<h2>الأدوات والنتائج ومصادرها</h2>
@forelse($d['instruments'] as $i)
<p><b>{{ $i['name'] }}</b> — {{ $i['kind'] }} — الإصدار: {{ $i['version'] ?? 'غير معروف' }} — التاريخ: {{ $i['performed_on'] ?? 'غير متوفر' }} — حالة المراجعة: {{ $i['review_status'] }}<br>
@if(!empty($i['tendencies'])) الميول كما تصفها الأداة: {{ implode('، ', $i['tendencies']) }} @elseif(!empty($i['result_text'])) النتيجة كما وردت: {{ $i['result_text'] }} @else <span class="na">غير متوفر</span> @endif</p>
@empty<p class="na">لا توجد نتائج مسجلة.</p>@endforelse
<p style="font-size:9.5pt">{{ $d['tendency_note'] }}</p>
<h2>شواهد مؤيدة</h2>
@forelse($d['evidence_supporting'] as $e)<p>• {{ $e['title'] }}: {{ $e['body'] }} <span class="tag {{ $e['source']==='ai_draft'?'ai':($e['source']==='practitioner'?'pr':'pf') }}">{{ $labels[$e['source']] }}</span></p>@empty<p class="na">غير متوفر</p>@endforelse
<h2>شواهد مخالفة</h2>
@forelse($d['evidence_contradicting'] as $e)<p>• {{ $e['title'] }}: {{ $e['body'] }} <span class="tag {{ $e['source']==='ai_draft'?'ai':'pr' }}">{{ $labels[$e['source']] }}</span></p>@empty<p class="na">لا توجد شواهد مخالفة مسجلة</p>@endforelse
<h2>مهارات مثبتة</h2>
<p>@if($d['proven_skills']) {{ implode('، ', $d['proven_skills']) }} @else <span class="na">غير متوفر</span> @endif</p>
<h2>مهارات تحتاج تنمية</h2>
<p>@if($d['skills_to_develop']) {{ implode('، ', (array)$d['skills_to_develop']) }} @else <span class="na">غير متوفر</span> @endif</p>
<h2>تفضيلات وبيئة العمل</h2><p>{{ is_array($d['preferences']) ? implode('، ', $d['preferences']) : ($d['preferences'] ?: 'غير متوفر') }}</p>
<h2>دور أو دوران للتجربة وأسبابهما</h2>
@forelse($d['role_suggestions'] as $t)<p>• {{ $t['role'] }} — {{ $t['readiness'] ?: 'قيد المراجعة' }} @if($t['reason']) — {{ $t['reason'] }} @endif</p>@empty<p class="na">لم يُرشح دور بعد</p>@endforelse
<h2>خطة 30 يومًا</h2>
@if($d['plan_30_days'])<p>الهدف: {{ $d['plan_30_days']['goal'] }}<br>الممارسة: {{ $d['plan_30_days']['practice'] ?: 'غير متوفر' }}<br>الموعد: {{ $d['plan_30_days']['due_on'] ?: 'غير متوفر' }}<br>مؤشر الإنجاز: {{ $d['plan_30_days']['indicator'] ?: 'غير متوفر' }}</p>@else<p class="na">غير متوفر</p>@endif
<h2>المراجعة</h2>
<p>المراجع: {{ $r->reviewer?->name ?? ($d['reviewer']['name'] ?? 'لم تتم المراجعة بعد') }} — تاريخ المراجعة: {{ $r->reviewed_at ? $r->reviewed_at->toDateString() : 'غير متوفر' }} — الحالة: {{ $r->status === 'reviewed' ? 'تمت المراجعة' : 'مسودة' }}</p>
<div class="limits"><b>حدود الاستنتاج:</b> {{ $d['limits'] }}</div>
</body></html>
