<html dir="rtl" lang="ar"><head><meta charset="utf-8"><style>
body{font-family:xbriyaz;color:#172B28;direction:rtl}
.frame{border:6px double #0B4B40;padding:26px;text-align:center}
h1{color:#0B4B40;font-size:34pt;margin:0 0 6px}
.name{font-size:28pt;color:#0C8B72;margin:18px 0}
.body{font-size:15pt;line-height:1.9}
.meta{font-size:10pt;color:#444;margin-top:18px}
.disc{font-size:9pt;color:#555;margin-top:14px}
table{width:100%;margin-top:22px}td{text-align:center;font-size:11pt}
</style></head><body><div class="frame">
<div style="font-size:12pt;color:#0B4B40">{{ config('makamin.association') }} — {{ config('makamin.name') }} | MAKAMIN</div>
<h1>{{ $s['title'] }}</h1>
<div class="body">تشهد {{ $s['issuer_name'] }} بأن</div>
<div class="name">{{ $s['name'] }}</div>
<div class="body">{{ $s['body_text'] }}</div>
<table><tr>
@foreach(($s['signatories'] ?? []) as $sg)<td><b>{{ $sg['name'] ?? '' }}</b><br>{{ $sg['title'] ?? '' }}</td>@endforeach
<td><img src="data:image/svg+xml;base64,{{ $qr }}" width="90" height="90"><br><span style="font-size:8pt">للتحقق: {{ $c->code }}</span></td>
</tr></table>
<div class="meta">تاريخ الإصدار: {{ $c->issued_at->timezone($tz)->toDateString() }} — الحالة: {{ $c->status === 'valid' ? 'صالحة' : 'ملغاة' }}</div>
<div class="disc">{{ $s['disclaimer'] }}</div>
</div></body></html>
