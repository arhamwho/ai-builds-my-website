<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Source;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class Researcher
{
    private bool $groundingDown = false;

    public function __construct(private GeminiClient $ai, private WebFetcher $web, private Extractor $extractor, private WebSearch $search) {}

    /** Gemini + Google Search grounding. Returns null if unavailable (e.g. free-tier quota), so callers can fall back. */
    private function grounded(string $prompt): ?array
    {
        if ($this->groundingDown) {
            return null;
        }
        try {
            return $this->ai->generate([['text' => $prompt]], null, false, true, 0.0);
        } catch (\Throwable) {
            $this->groundingDown = true;

            return null;
        }
    }

    /** Runs (or resumes) research. Stops early with status "disambiguate" if several businesses match. */
    public function run(Project $p): void
    {
        set_time_limit(300);

        // 1. Which business is this? Skip the search if the user pointed at a specific listing.
        if ($p->selected_candidate === null && ! $p->google_url) {
            $cands = $this->findCandidates($p);
            if (count($cands) > 1) {
                $p->update(['candidates' => $cands, 'status' => 'disambiguate']);

                return;
            }
            if (! $cands) {
                $p->sources()->create(['type' => 'search', 'label' => 'Web search', 'status' => 'failed',
                    'note' => 'The web search found no matching business, or it was unavailable/rate-limited. Using only what you provided - or try again in a minute.']);
            }
            $p->update(['candidates' => $cands, 'selected_candidate' => $cands[0] ?? ['none' => true]]);
        }

        // 2. Register every link we know about.
        $this->registerLinks($p);

        // 3. Read each source once.
        foreach ($p->sources()->where('status', 'pending')->get() as $s) {
            $this->process($s);
        }

        // 4. Grounded web search for the chosen business.
        $cand = $p->selected_candidate;
        if ($cand && empty($cand['none']) && ! $p->sources()->where('type', 'search')->exists()) {
            try {
                $this->searchProfile($p, $cand);
            } catch (\Throwable $e) {
                $p->sources()->create(['type' => 'search', 'label' => 'Web search', 'status' => 'failed', 'note' => substr($e->getMessage(), 0, 300)]);
            }
        }

        // 5. Extract verified facts.
        $this->extractAll($p);
        $p->update(['status' => 'review']);
    }

    public function extractAll(Project $p): void
    {
        foreach ($p->sources()->where('status', 'ok')->whereNull('extracted_at')->get() as $s) {
            if (trim((string) $s->text) === '') {
                continue;
            }
            try {
                $this->extractor->extract($p, $s);
            } catch (\Throwable $e) {
                $s->update(['note' => 'AI extraction failed: '.substr($e->getMessage(), 0, 200)]);
            }
        }
    }

    /** @return array<int,array{name:string,address:string,category:string,website:string}> */
    private function findCandidates(Project $p): array
    {
        $rules = 'Return ONLY a JSON array (max 5) of DISTINCT businesses (different branches/addresses count as distinct): '
            .'[{"name":"","address":"","category":"","website":""}]. Use "" for anything not stated. '
            .'Do not invent businesses or details. If none, return [].';

        $r = $this->grounded("Use Google Search to find real businesses named \"{$p->name}\" in or near {$p->city}. ".$rules);
        if ($r) {
            $text = $r['text'];
        } else {
            $results = $this->search->search("{$p->name} {$p->city}");
            if (! $results) {
                return [];
            }
            $prompt = "Using ONLY these web search results, find businesses named \"{$p->name}\" in or near {$p->city}. ".$rules
                .' "website" must be one of the result URLs below.'."\n\nRESULTS:\n"
                .collect($results)->map(fn ($x) => "{$x['url']} | {$x['title']} | {$x['snippet']}")->implode("\n");
            $text = $this->ai->generate([['text' => $prompt]], null, true, false, 0.0)['text'];
        }

        try {
            $list = GeminiClient::decode($text);
        } catch (\Throwable) {
            return [];
        }

        return collect($list)->filter(fn ($c) => is_array($c) && ! empty($c['name']))
            ->map(fn ($c) => [
                'name' => (string) $c['name'], 'address' => (string) ($c['address'] ?? ''),
                'category' => (string) ($c['category'] ?? ''), 'website' => (string) ($c['website'] ?? ''),
            ])->take(5)->values()->all();
    }

    private function registerLinks(Project $p): void
    {
        $add = function (string $type, string $label, string $url) use ($p) {
            $p->sources()->firstOrCreate(['url' => $url], ['type' => $type, 'label' => $label]);
        };
        if ($p->google_url) {
            $add('google', 'Google Business listing', $p->google_url);
        }
        foreach ($p->social_links ?? [] as $u) {
            $add('social', parse_url($u, PHP_URL_HOST) ?: $u, $u);
        }
        $site = $p->selected_candidate['website'] ?? '';
        if ($site && filter_var(preg_match('#^https?://#', $site) ? $site : "https://$site", FILTER_VALIDATE_URL)) {
            $add('web', 'Website '.$site, $site);
        }
    }

    public function process(Source $s): void
    {
        try {
            switch ($s->type) {
                case 'web': case 'social': case 'google':
                    $r = $this->web->fetch($s->url);
                    $s->update(['status' => $r['status'], 'text' => $r['text'], 'note' => $r['note']]);
                    break;
                case 'pdf':
                    $path = Storage::disk('local')->path($s->path);
                    $text = trim((new Parser)->parseFile($path)->getText());
                    $note = null;
                    if (mb_strlen($text) < 50) { // scanned PDF -> vision OCR
                        $text = $this->ai->transcribe(file_get_contents($path), 'application/pdf');
                        $note = 'Scanned PDF, read with AI OCR';
                    }
                    $s->update(['status' => $text ? 'ok' : 'failed', 'text' => $text, 'note' => $text ? $note : 'No readable text in this PDF.']);
                    break;
                case 'doc':
                    $s->update(['status' => 'ok', 'text' => mb_substr(file_get_contents(Storage::disk('local')->path($s->path)), 0, 15000)]);
                    break;
                case 'image':
                    $path = Storage::disk('public')->path($s->path);
                    $mime = mime_content_type($path) ?: 'image/jpeg';
                    $text = $this->ai->transcribe(file_get_contents($path), $mime);
                    $s->update(['status' => 'ok', 'text' => $text, 'note' => $text ? 'Text read from image' : 'Photo (used in gallery, no readable text)']);
                    break;
            }
        } catch (\Throwable $e) {
            $s->update(['status' => $s->type === 'image' ? 'ok' : 'failed', 'note' => substr($e->getMessage(), 0, 300)]);
        }
    }

    private function searchProfile(Project $p, array $cand): void
    {
        $id = trim("{$cand['name']}, {$cand['address']} ({$cand['website']})");
        $r = $this->grounded("Using Google Search, find publicly listed details for this specific business only: {$id}. "
            .'List, only if they appear in the results: phone, email, address, opening hours, services/products with prices, and what the business says about itself. '
            .'Write "not found" for anything missing. Never guess. Ignore other businesses with a similar name.');

        if ($r) {
            $links = collect($r['sources'])->pluck('url')->take(6)->implode(', ');
            $text = $r['text'];
            $note = 'AI-summarised Google results - please double-check. '.($links ? 'Sources: '.$links : '');
        } else {
            $results = [];
            foreach ([trim($cand['name'].' '.$cand['address']), trim($cand['name'].' '.$p->city)] as $q) {
                $results = $this->search->search($q);
                if ($results) {
                    break;
                }
            }
            $host = strtolower((string) parse_url(preg_match('#^https?://#', $cand['website']) ? $cand['website'] : 'https://'.$cand['website'], PHP_URL_HOST));
            if ($host) { // prefer the chosen business's own site over lookalikes
                $mine = array_values(array_filter($results, fn ($x) => str_ends_with($x['host'], preg_replace('/^www\./', '', $host))));
                $results = $mine ?: $results;
            }
            $results = array_slice($results, 0, 6);
            if (! $results) {
                $p->sources()->create(['type' => 'search', 'label' => 'Web search', 'status' => 'failed', 'note' => 'Web search returned nothing (it may be rate-limited). Try again in a minute.']);

                return;
            }
            $text = WebSearch::toText($results);
            $note = 'Web search result snippets - may include similarly named businesses, please double-check. From: '.collect($results)->pluck('host')->unique()->implode(', ');
        }

        $p->sources()->create([
            'type' => 'search', 'label' => 'Web search', 'status' => 'ok',
            'text' => "Selected business: {$id}\n\n".$text, 'note' => $note,
        ]);
    }
}
