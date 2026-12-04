<?php

namespace App\Services;

/**
 * Last line of defence against invented facts: every number, e-mail and URL in
 * generated copy must literally exist in the confirmed facts.
 */
class FactGuard
{
    /** @return string[] human-readable violations */
    public function violations(array $content, string $corpus): array
    {
        $corpus = mb_strtolower($corpus);
        $nums = $this->numbers($corpus);
        $bad = [];

        foreach ($this->strings($content) as $s) {
            foreach ($this->numbers($s) as $n) {
                if (! in_array($n, $nums, true)) {
                    $bad[] = "number \"$n\"";
                }
            }
            preg_match_all('/[\w.+-]+@[\w-]+\.[\w.]+|https?:\/\/\S+|www\.\S+/i', $s, $m);
            foreach ($m[0] as $x) {
                if (! str_contains($corpus, rtrim(mb_strtolower($x), '.,)'))) {
                    $bad[] = "link/email \"$x\"";
                }
            }
        }

        return array_values(array_unique($bad));
    }

    private function numbers(string $s): array
    {
        preg_match_all('/\d[\d,.]*/', $s, $m);

        return array_values(array_unique(array_filter(array_map(
            fn ($n) => rtrim(str_replace(',', '', $n), '.'), $m[0]
        ), fn ($n) => $n !== '')));
    }

    private function strings(array $a): array
    {
        $out = [];
        array_walk_recursive($a, function ($v) use (&$out) {
            if (is_string($v)) {
                $out[] = $v;
            }
        });

        return $out;
    }
}
