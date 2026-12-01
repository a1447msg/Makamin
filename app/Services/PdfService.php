<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Report;
use Mpdf\Mpdf;

/** توليد PDF عربي RTL قابل للطباعة عبر mPDF (خط xbriyaz المرفق مع المكتبة يدعم تشكيل العربية). */
class PdfService
{
    private function mpdf(string $orientation = 'P'): Mpdf
    {
        $dir = storage_path('framework/mpdf');
        @mkdir($dir, 0775, true);
        $m = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'orientation' => $orientation, 'tempDir' => $dir,
            'default_font' => 'xbriyaz', 'directionality' => 'rtl', 'autoScriptToLang' => true, 'autoLangToFont' => true,
            'margin_left' => 14, 'margin_right' => 14, 'margin_top' => 14, 'margin_bottom' => 14]);
        $m->SetDirectionality('rtl');
        $m->SetTitle(config('makamin.name'));
        $m->SetCreator(config('makamin.name'));

        return $m;
    }

    public function certificate(Certificate $c): string
    {
        $url = route('verify.show', $c->code);
        $qr = base64_encode(app(CertificateService::class)->qrSvg($url));
        $html = view('pdf.certificate', ['c' => $c, 's' => $c->snapshot, 'qr' => $qr, 'url' => $url, 'tz' => config('makamin.display_timezone')])->render();
        $m = $this->mpdf('L');
        $m->WriteHTML($html);

        return $m->Output('', 'S');
    }

    public function report(Report $r): string
    {
        $html = view('pdf.report', ['r' => $r, 'd' => $r->snapshot, 'labels' => ReportBuilder::SOURCE_LABELS])->render();
        $m = $this->mpdf();
        $m->WriteHTML($html);

        return $m->Output('', 'S');
    }
}
