<?php

declare(strict_types=1);

use App\Support\Text;

test('a phrase is found only as whole words', function (string $text, string $phrase, bool $found): void {
    expect(Text::containsPhrase($text, $phrase))->toBe($found);
})->with([
    'same words' => ['Returns take 30 days.', '30 days', true],
    'other case' => ['YES, 30 DAYS', '30 days', true],
    'part of a longer number' => ['Returns take 130 days.', '30 days', false],
    'part of a longer word' => ['It is atoxic.', 'toxic', false],
    'next to a currency sign' => ['It costs €24.', '€24', true],
    'next to a percent sign' => ['You get 12 % off', '12 %', true],
    'curly apostrophe' => ['We don’t ship there', "don't ship", true],
    'en dash and hard space' => ["2–4\u{00A0}cm", '2-4 cm', true],
]);

test('numbers are written in one way', function (): void {
    expect(Text::numbers('Two pots for 4,90 or 11.50 euros, open 9:00'))->toBe(['2', '4.9', '11.5', '9:00']);
});

test('signs and words for units are equal', function (): void {
    expect(Text::units('12% off, 5 €, 45 cm'))->toBe(Text::units('12 percent, 5 euros, 45 cm'))
        ->and(Text::units('12 percent'))->not->toBe(Text::units('12 euros'));
});

test('a thousands separator is not a decimal point', function (): void {
    expect(Text::numbers('1,000 euros'))->toBe(['1000'])
        ->and(Text::numbers('1 euro'))->toBe(['1'])
        ->and(Text::numbers('4,900 and 4,90'))->toBe(['4900', '4.9']);
});

test('"one" is a number only before a unit', function (): void {
    expect(Text::numbers('One of them, within one day'))->toBe(['1']);
});

test('keywords ignore endings and common words', function (): void {
    expect(Text::keywords('The returned items'))->toBe(['retur', 'item'])
        ->and(Text::keywords('Returns'))->toBe(['retur'])
        ->and(Text::keywords('2 years'))->toBe(['year']);
});
