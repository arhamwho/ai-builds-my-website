<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiClient
{
    /**
     * @param  array  $parts  Gemini "parts" (text or inline_data)
     * @return array{text:string,sources:array}
     */
    public function generate(array $parts, ?string $system = null, bool $json = false, bool $search = false, float $temperature = 0.2): array
    {
        $key = config('services.gemini.key');
        if (! $key) {
            throw new RuntimeException('GEMINI_API_KEY is not set. Add it to .env (free key: https://aistudio.google.com/apikey).');
        }

        $body = [
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => ['temperature' => $temperature],
        ];
        if ($system) {
            $body['systemInstruction'] = ['parts' => [['text' => $system]]];
        }
        if ($json) {
            $body['generationConfig']['responseMimeType'] = 'application/json';
        }
        if ($search) {
            $body['tools'] = [['google_search' => new \stdClass]];
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.config('services.gemini.model').':generateContent';

        $res = null;
        for ($i = 0; $i < 3; $i++) {
            $res = Http::withHeaders(['x-goog-api-key' => $key])->timeout(120)->post($url, $body);
            // Grounding quota errors won't fix themselves in seconds - fail fast so callers can fall back.
            if (! in_array($res->status(), [429, 500, 503]) || $search) {
                break;
            }
            sleep(2 * ($i + 1));
        }
        if ($res->failed()) {
            throw new RuntimeException('Gemini error '.$res->status().': '.($res->json('error.message') ?? substr($res->body(), 0, 300)));
        }

        $cand = $res->json('candidates.0') ?? [];
        $text = collect($cand['content']['parts'] ?? [])->pluck('text')->filter()->implode('');
        $sources = collect($cand['groundingMetadata']['groundingChunks'] ?? [])
            ->map(fn ($c) => ['title' => $c['web']['title'] ?? '', 'url' => $c['web']['uri'] ?? ''])
            ->filter(fn ($s) => $s['url'])->unique('url')->values()->all();

        return ['text' => $text, 'sources' => $sources];
    }

    public function json(array $parts, ?string $system = null, float $temperature = 0.2): array
    {
        return self::decode($this->generate($parts, $system, true, false, $temperature)['text']);
    }

    public static function decode(string $text): array
    {
        $t = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text)));
        $d = json_decode($t, true);
        if (! is_array($d) && preg_match('/[\[{].*[\]}]/s', $t, $m)) {
            $d = json_decode($m[0], true);
        }
        if (! is_array($d)) {
            throw new RuntimeException('AI returned invalid JSON.');
        }

        return $d;
    }

    /** OCR / transcribe an image or scanned PDF. Returns '' when there is no readable text. */
    public function transcribe(string $binary, string $mime): string
    {
        $r = $this->generate([
            ['text' => 'Transcribe ALL readable text in this file verbatim (menus, price lists, signs, contact details, tables). Keep prices exactly as written. Do not add, summarise or guess anything. If there is no readable text, reply with exactly: NO_TEXT'],
            ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($binary)]],
        ], null, false, false, 0.0);

        $t = trim($r['text']);

        return $t === 'NO_TEXT' ? '' : $t;
    }
}
