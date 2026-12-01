<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\ContentUnit;
use App\Models\Report;
use App\Models\SitePage;
use App\Models\SiteSetting;
use App\Models\Track;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    /** محتوى الصفحات قابل للإدارة من الجدول؛ الافتراضي من ملف الإعداد الأولي. */
    private function page(string $slug): array
    {
        $db = SitePage::where('slug', $slug)->where('published', true)->first();
        $default = config('site_content.pages.'.$slug, ['title' => $slug, 'blocks' => []]);

        return ['title' => $db->title ?? $default['title'], 'blocks' => $db?->blocks ?? $default['blocks']];
    }

    public function home()
    {
        $home = SitePage::where('slug', 'home')->first();
        $blocks = $home?->blocks ?? config('site_content.pages.home.blocks');
        $theme = SiteSetting::find('theme')?->value;

        return Inertia::render('Public/Home', ['blocks' => collect($blocks)->where('visible', true)->sortBy('order')->values()->all(), 'theme' => $theme]);
    }

    public function show(string $slug)
    {
        abort_unless(in_array($slug, ['about', 'methodology', 'help', 'privacy', 'terms', 'accessibility'], true), 404);

        return Inertia::render('Public/Page', ['slug' => $slug] + $this->page($slug));
    }

    public function tracks()
    {
        return Inertia::render('Public/Tracks', ['tracks' => Track::all(['key', 'name', 'audience', 'description'])->map(fn ($t) => $t->toArray() + [
            'duration' => config('site_content.durations.'.$t->audience)]), 'note' => 'المدد والشروط قابلة للتعديل، وهي مدد تشغيل أولية وليست قواعد علمية منسوبة للدكتور.']);
    }

    /** المكتبة: دروس مقروءة كاملة داخل المنصة (لا روابط خارجية بديلة). */
    public function library()
    {
        return Inertia::render('Public/Library', ['units' => ContentUnit::where('status', 'published')->where('is_public', true)->whereNull('club_id')->orderBy('lesson_no')->get(['key', 'lesson_no', 'title', 'objective', 'minutes'])]);
    }

    public function lesson(string $key)
    {
        $u = ContentUnit::where('key', $key)->where('status', 'published')->where('is_public', true)->firstOrFail();
        $all = ContentUnit::where('status', 'published')->where('is_public', true)->orderBy('lesson_no')->get(['key', 'title', 'lesson_no']);
        $i = $all->search(fn ($x) => $x->key === $key);

        return Inertia::render('Public/Lesson', ['unit' => ['key' => $u->key, 'no' => $u->lesson_no, 'title' => $u->title, 'objective' => $u->objective, 'minutes' => $u->minutes, 'body' => \App\Support\Html::clean($u->body), 'example' => $u->example,
            'activity_prompt' => $u->activity_prompt, 'source' => $u->source, 'rights' => $u->rights, 'version' => $u->version], 'prev' => $i > 0 ? $all[$i - 1] : null, 'next' => $i < $all->count() - 1 ? $all[$i + 1] : null]);
    }

    /** المراجع والمصادر مستقلة عن المكتبة: ما قُرئ، وما لم يُتح، وحالة الاعتماد. */
    public function sources()
    {
        return Inertia::render('Public/Sources', ['sources' => \App\Models\MethodSource::orderBy('kind')->orderBy('id')->get(['title', 'owner', 'url', 'kind', 'approval_status', 'notes', 'accessed_on', 'access_status'])]);
    }

    public function verifyForm(Request $request)
    {
        if ($c = trim((string) $request->query('code'))) {
            return redirect()->route('verify.show', strtoupper($c));
        }

        return Inertia::render('Public/Verify', ['result' => null, 'code' => null]);
    }

    /** صفحة تحقق عامة محدودة: لا إجابات ولا نمط قوة ولا تقرير. */
    public function verify(string $code, CertificateService $svc)
    {
        $c = Certificate::where('code', strtoupper($code))->first();

        return Inertia::render('Public/Verify', ['code' => $code, 'result' => $c ? $svc->publicView($c) : null]);
    }

    public function qr(string $code, CertificateService $svc)
    {
        abort_unless(Certificate::where('code', strtoupper($code))->exists(), 404);

        return response($svc->qrSvg(route('verify.show', strtoupper($code))), 200, ['Content-Type' => 'image/svg+xml']);
    }

    /** بطاقة مشتركة: الحقول التي اختارها صاحبها فقط، صالحة زمنيًا وقابلة للإلغاء. */
    public function share(string $token)
    {
        $r = Report::where('share_token_hash', hash('sha256', $token))->first();
        abort_unless($r && ! $r->share_revoked_at && $r->share_expires_at?->isFuture(), 404, 'الرابط غير صالح أو منتهٍ.');
        $d = $r->snapshot;
        $f = $r->share_fields ?? [];
        $out = [];
        in_array('name', $f, true) && $out['الاسم'] = $d['person']['certificate_name'] ?: $d['person']['name'];
        in_array('tendencies', $f, true) && $out['الميول كما تصفها الأداة'] = collect($d['instruments'])->map(fn ($i) => $i['name'].': '.implode('، ', $i['tendencies'] ?? []))->filter()->values()->all();
        in_array('proven_skills', $f, true) && $out['مهارات مثبتة'] = $d['proven_skills'];
        in_array('role_suggestions', $f, true) && $out['أدوار مقترحة للتجربة'] = collect($d['role_suggestions'])->pluck('role')->all();

        return Inertia::render('Public/Share', ['fields' => $out, 'limits' => $d['limits'], 'expires_at' => $r->share_expires_at->toDateString()]);
    }

    public function cron(Request $request, string $token)
    {
        abort_unless(filled(config('makamin.cron_token')) && hash_equals(config('makamin.cron_token'), $token), 404);
        \Illuminate\Support\Facades\Artisan::call('schedule:run');

        return response('ok', 200, ['Content-Type' => 'text/plain']);
    }
}
