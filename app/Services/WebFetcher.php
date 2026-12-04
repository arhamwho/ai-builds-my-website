<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;

class WebFetcher
{
    private const SOCIAL = ['instagram.com', 'facebook.com', 'fb.com', 'twitter.com', 'x.com', 'linkedin.com', 'tiktok.com', 'youtube.com'];

    /** @return array{status:string,text:string,note:?string} status: ok | blocked | failed */
    public function fetch(string $url): array
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! $host || ! $this->isPublicHost($host)) {
            return $this->r('failed', '', 'That address is not a public website.');
        }

        try {
            $res = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; SiteBuilderBot/1.0)',
                'Accept-Language' => 'en',
            ])->timeout(15)->withOptions(['allow_redirects' => ['max' => 4]])->get($url);
        } catch (\Throwable $e) {
            return $this->r('failed', '', 'Could not connect: '.substr($e->getMessage(), 0, 120));
        }

        $isSocial = $this->matches($host, self::SOCIAL);
        $isGoogle = str_contains($host, 'google.') || $host === 'g.page' || str_contains($host, 'goo.gl');

        if (in_array($res->status(), [401, 403, 429, 999])) {
            return $this->r('blocked', '', "The site refused automated access (HTTP {$res->status()}).");
        }
        if ($res->failed()) {
            return $this->r('failed', '', "The page returned HTTP {$res->status()}.");
        }

        $parts = $this->extract(substr($res->body(), 0, 2_000_000), $isSocial || $isGoogle);
        $text = trim($parts);

        if ($isSocial && mb_strlen($text) < 60) {
            return $this->r('blocked', '', 'This social site hides its content behind a login wall, so nothing could be read.');
        }
        if ($isGoogle && mb_strlen($text) < 80) {
            return $this->r('blocked', '', 'Google listings load with JavaScript and cannot be read directly.');
        }
        if (mb_strlen($text) < 80) {
            return $this->r('blocked', '', 'The page had almost no readable text (it may be built with JavaScript).');
        }

        $note = ($isSocial || $isGoogle) ? 'Only the public preview text was available.' : null;

        return $this->r('ok', $text, $note);
    }

    private function extract(string $html, bool $metaOnly): string
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $xp = new DOMXPath($dom);

        $out = [];
        $title = $xp->query('//title')->item(0)?->textContent;
        if ($title) {
            $out[] = 'TITLE: '.$this->clean($title);
        }
        foreach ($xp->query('//meta[@name="description" or starts-with(@property,"og:")]') as $m) {
            $c = trim($m->getAttribute('content'));
            if ($c !== '' && ! preg_match('/image|url|type|site_name/', $m->getAttribute('property'))) {
                $out[] = 'META '.($m->getAttribute('name') ?: $m->getAttribute('property')).': '.$this->clean($c);
            }
        }
        if ($metaOnly) {
            return implode("\n", $out);
        }

        foreach ($xp->query('//script[@type="application/ld+json"]') as $s) {
            $out[] = 'JSON-LD: '.substr($this->clean($s->textContent), 0, 3000);
        }
        foreach ($xp->query('//a[starts-with(@href,"tel:")]') as $a) {
            $out[] = 'PHONE LINK: '.trim(substr($a->getAttribute('href'), 4));
        }
        foreach ($xp->query('//a[starts-with(@href,"mailto:")]') as $a) {
            $out[] = 'EMAIL LINK: '.trim(explode('?', substr($a->getAttribute('href'), 7))[0]);
        }
        foreach ($xp->query('//script|//style|//noscript|//svg|//iframe') as $n) {
            $n->parentNode?->removeChild($n);
        }
        $body = $xp->query('//body')->item(0);
        if ($body) {
            $out[] = 'PAGE TEXT: '.$this->clean($body->textContent);
        }

        return substr(implode("\n", $out), 0, 14000);
    }

    private function clean(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private function matches(string $host, array $domains): bool
    {
        foreach ($domains as $d) {
            if ($host === $d || str_ends_with($host, '.'.$d)) {
                return true;
            }
        }

        return false;
    }

    /** SSRF guard: only public IPs. */
    private function isPublicHost(string $host): bool
    {
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if ($ip === $host && ! filter_var($host, FILTER_VALIDATE_IP)) {
            return false; // DNS failed
        }

        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    private function r(string $status, string $text, ?string $note): array
    {
        return compact('status', 'text', 'note');
    }
}
