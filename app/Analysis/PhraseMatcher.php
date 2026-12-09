<?php

namespace App\Analysis;

final class PhraseMatcher
{
    public static function matching(string $body, array $phrases): array
    {
        $matches = [];

        foreach ($phrases as $phrase) {
            $words = preg_split('/\s+/u', $phrase, -1, PREG_SPLIT_NO_EMPTY);
            if (!$words) {
                continue;
            }

            $literal = implode('\s+', array_map(fn (string $word) => preg_quote($word, '/'), $words));
            if (preg_match('/(?<![\p{L}\p{N}_])'.$literal.'(?![\p{L}\p{N}_])/iu', $body, $match)) {
                $matches[mb_strtolower($phrase)] = $match[0];
            }
        }

        return array_values($matches);
    }
}
