<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Keyless web search (Brave Search HTML). Used when Gemini's Google-Search grounding
 * is unavailable (e.g. free-tier quota). Returns real titles, snippets and hosts only.
 */
class WebSearch
{
    /** @return array<int,array{title:string,host:string,url:string,snippet:string}> */
    public function search(string $query, int $limit = 8): array
    {
        $key = 'websearch:'.md5(mb_strtolower($query));
        if ($hit = Cache::get($key)) {
            return $hit;
        }
        $out = config('services.brave.key') ? $this->viaApi($query, $limit) : $this->viaHtml($query, $limit);
        if ($out) {
            Cache::put($key, $out, now()->addHours(6));
        }

        return $out;
    }

    /** Official Brave Search API (optional, reliable): set BRAVE_SEARCH_API_KEY. */
    private function viaApi(string $query, int $limit): array
    {
        try {
            $res = Http::withHeaders(['X-Subscription-Token' => config('services.brave.key'), 'Accept' => 'application/json'])
                ->timeout(15)->get('https://api.search.brave.com/res/v1/web/search', ['q' => $query, 'count' => $limit]);
        } catch (\Throwable) {
            return [];
        }
        if ($res->failed()) {
            return [];
        }

        return collect($res->json('web.results', []))->take($limit)->map(fn ($r) => [
            'title' => trim(strip_tags($r['title'] ?? '')),
            'host' => strtolower((string) parse_url($r['url'] ?? '', PHP_URL_HOST)),
            'url' => $r['url'] ?? '',
            'snippet' => trim(preg_replace('/\s+/u', ' ', strip_tags($r['description'] ?? ''))),
        ])->filter(fn ($r) => $r['url'])->values()->all();
    }

    private function viaHtml(string $query, int $limit): array
    {
        $res = null;
        for ($i = 0; $i < 2; $i++) {
            try {
                $res = Http::withOptions(['version' => 2.0])->withHeaders([ // Brave rejects HTTP/1.1 clients
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
                    'Accept-Language' => 'en',
                ])->timeout(15)->get('https://search.brave.com/search', ['q' => $query, 'source' => 'web']);
            } catch (\Throwable) {
                return [];
            }
            if ($res->status() !== 429) {
                break;
            }
            sleep(4); // Brave throttles bursts; don't hammer it
        }
        if ($res->failed()) {
            return [];
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$res->body());
        libxml_clear_errors();
        $xp = new DOMXPath($dom);

        $out = [];
        foreach ($xp->query('//div[contains(@class,"snippet") and @data-type="web"]') as $div) {
            $cite = $xp->query('.//cite', $div)->item(0)?->textContent ?? '';
            if (! preg_match('#(https?)://([^\s›/]+)#u', $cite, $m)) {
                continue;
            }
            $title = $xp->query('.//*[contains(@class,"search-snippet-title")]', $div)->item(0);
            $snip = $xp->query('.//*[contains(@class,"generic-snippet")]', $div)->item(0);
            $go = $xp->query('.//a[starts-with(@href,"/go/")]', $div)->item(0)?->getAttribute('href');
            $out[] = [
                'go' => $go,
                'title' => $title ? trim($title->getAttribute('title') ?: $title->textContent) : '',
                'host' => strtolower($m[2]),
                'url' => $m[1].'://'.strtolower($m[2]),
                'snippet' => $snip ? trim(preg_replace('/\s+/u', ' ', $snip->textContent)) : '',
            ];
            if (count($out) >= $limit) {
                break;
            }
        }

        // Resolve Brave's redirect links to the real page URLs (falls back to the site root).
        foreach ($out as $i => &$r) {
            if ($i < 6 && $r['go']) {
                $r['url'] = $this->destination($r['go']) ?: $r['url'];
            }
            unset($r['go']);
        }

        return $out;
    }

    private function destination(string $go): ?string
    {
        try {
            $res = Http::withOptions(['version' => 2.0])->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
            ])->timeout(10)->get('https://search.brave.com'.$go);
        } catch (\Throwable) {
            return null;
        }
        if ($res->successful() && preg_match('/class="destination[^"]*"\s+href="(https?:\/\/[^"]+)"/', $res->body(), $m)) {
            return html_entity_decode($m[1]);
        }

        return null;
    }

    /** Plain-text rendering of results, used as evidence for extraction. */
    public static function toText(array $results): string
    {
        return collect($results)->map(fn ($r) => "[{$r['host']}] {$r['title']}: {$r['snippet']}")->implode("\n");
    }
}
