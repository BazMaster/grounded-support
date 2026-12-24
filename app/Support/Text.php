<?php

declare(strict_types=1);

namespace App\Support;

final class Text
{
    private const array NUMBER_WORDS = [
        'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9,
        'ten' => 10, 'eleven' => 11, 'twelve' => 12, 'thirteen' => 13, 'fourteen' => 14, 'fifteen' => 15,
        'sixteen' => 16, 'seventeen' => 17, 'eighteen' => 18, 'nineteen' => 19, 'twenty' => 20, 'thirty' => 30,
        'forty' => 40, 'fifty' => 50, 'sixty' => 60, 'seventy' => 70, 'eighty' => 80, 'ninety' => 90,
        'hundred' => 100, 'thousand' => 1000,
    ];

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
     * Numbers in the text, digits and number words, written in one way: "4,90" and "4.90" are equal.
     * "One" is a number only before a unit, because it is mostly used in other ways ("this one").
     *
     * @return list<string>
     */
    public static function numbers(string $text): array
    {
        $text = (string) preg_replace('/\bone(?= (minute|hour|day|week|month|year|euro)\b)/', '1', self::normalise($text));
        $text = (string) preg_replace_callback(
            '/\b('.implode('|', array_keys(self::NUMBER_WORDS)).')\b/',
            fn (array $match): string => (string) self::NUMBER_WORDS[$match[1]],
            $text,
        );
        preg_match_all('/\d+(?:[.,:]\d+)*/', $text, $matches);

        return array_values(array_unique(array_map(self::canonicalNumber(...), $matches[0])));
    }

    /**
     * Units in the text, so that "30 days" and "30 years", or "12 percent" and "12 euros", are different.
     *
     * @return list<string>
     */
    public static function units(string $text): array
    {
        $text = str_replace(['%', '€'], [' percent ', ' euro '], self::normalise($text));
        preg_match_all('/(?<!\p{L})(minute|hour|day|week|month|year|percent|euro|cm|km|kg)s?(?!\p{L})/u', $text, $matches);

        return array_values(array_unique($matches[1]));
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
        // "1,000" is a thousand, "4,90" is a price.
        $number = (string) preg_replace('/,(?=\d{3}(?!\d))/', '', $number);
        $number = str_replace(',', '.', $number);

        return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
    }
}
