<?php

declare(strict_types=1);

use App\Ai\PriceList;

function prices(): PriceList
{
    return new PriceList(['m' => [
        ['up_to_input_tokens' => 100, 'input_usd' => 0.1, 'output_usd' => 0.5],
        ['up_to_input_tokens' => null, 'input_usd' => 0.5, 'output_usd' => 2.5],
    ]]);
}

test('the cost is rounded up to a whole microdollar', function (): void {
    expect(prices()->cost('m', 100, 10))->toBe(15)
        ->and(prices()->cost('m', 1, 0))->toBe(1);
});

test('a long prompt pays the higher price for the whole request', function (): void {
    expect(prices()->cost('m', 101, 10))->toBe(76);
});

test('a model without a known price cannot be used', function (): void {
    prices()->cost('unknown', 1, 1);
})->throws(InvalidArgumentException::class);
