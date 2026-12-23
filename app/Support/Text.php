<?php

declare(strict_types=1);

namespace App\Support;

final class Text
{
    /**
     * Makes two texts comparable: same case, spaces, quotation marks and dashes.
     */
    public static function normalise(string $text): string
    {
        $text = strtr($text, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', "\u{00A0}" => ' ', "\u{202F}" => ' ']);

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }

    /**
     * True if the phrase is in the text and is not a part of a longer word or number.
     */
    public static function containsPhrase(string $text, string $phrase): bool
    {
        $pattern = '/(?<![\p{L}\p{N}])'.preg_quote(self::normalise($phrase), '/').'(?![\p{L}\p{N}])/u';

        return preg_match($pattern, self::normalise($text)) === 1;
    }

    /** @return list<string> */
    public static function sentences(string $text): array
    {
        return preg_split('/(?<=[.!?])\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Numbers in the text, digits and small number words, written in one way: "4,90" and "4.90" are equal.
     *
     * @return list<string>
     */
    public static function numbers(string $text): array
    {
        $words = [
            'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5', 'six' => '6', 'seven' => '7',
            'eight' => '8', 'nine' => '9', 'ten' => '10', 'twelve' => '12', 'fourteen' => '14', 'thirty' => '30',
        ];
        $text = (string) preg_replace_callback(
            '/\b('.implode('|', array_keys($words)).')\b/',
            fn (array $match): string => $words[$match[1]],
            self::normalise($text),
        );
        preg_match_all('/\d+(?:[.,:]\d+)*/', $text, $matches);

        return array_values(array_unique(array_map(self::canonicalNumber(...), $matches[0])));
    }

    /**
     * Words that carry meaning, cut to a rough stem, so that "returns" and "returned" are equal.
     *
     * @return list<string>
     */
    public static function keywords(string $text): array
    {
        $common = ['the', 'and', 'for', 'you', 'your', 'our', 'are', 'can', 'with', 'that', 'this', 'from', 'have', 'has', 'was', 'will', 'not', 'but', 'they', 'them', 'any', 'all', 'its', 'yes'];
        $words = preg_split('/[^\p{L}\p{N}]+/u', self::normalise($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_filter($words, fn (string $word): bool => mb_strlen($word) > 2 && ! in_array($word, $common, true));

        return array_values(array_unique(array_map(
            fn (string $word): string => mb_substr(rtrim($word, 's'), 0, 5),
            $words,
        )));
    }

    private static function canonicalNumber(string $number): string
    {
        $number = str_replace(',', '.', $number);

        return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
    }
}
