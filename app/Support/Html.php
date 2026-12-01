<?php

namespace App\Support;

/** تنقية المحتوى الغني (XSS) بقائمة بيضاء. */
final class Html
{
    private static ?\HTMLPurifier $p = null;

    public static function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }
        if (! self::$p) {
            $dir = storage_path('framework/purifier');
            @mkdir($dir, 0775, true);
            $c = \HTMLPurifier_Config::createDefault();
            $c->set('Cache.SerializerPath', $dir);
            $c->set('HTML.Allowed', 'p,br,strong,b,em,i,u,ul,ol,li,h2,h3,h4,blockquote,a[href|title],hr,table,thead,tbody,tr,th,td');
            $c->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $c->set('HTML.TargetBlank', true);
            $c->set('HTML.Nofollow', true);
            $c->set('Core.Encoding', 'UTF-8');
            self::$p = new \HTMLPurifier($c);
        }

        return self::$p->purify($html);
    }

    /** يمنع SSRF: يقبل روابط http(s) العامة فقط (لا IP خاصة ولا localhost). */
    public static function safeUrl(?string $url): ?string
    {
        if (blank($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $p = parse_url($url);
        if (! in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host'])) {
            return null;
        }
        $host = strtolower($p['host']);
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return null;
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return $url;
    }
}
