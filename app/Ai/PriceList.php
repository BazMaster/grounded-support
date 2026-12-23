<?php

declare(strict_types=1);

namespace App\Ai;

use InvalidArgumentException;

/** Prices of paid models, in millionths of a US dollar. */
final readonly class PriceList
{
    /** @param array<string, list<array{up_to_input_tokens: ?int, input_usd: float, output_usd: float}>> $prices per million tokens */
    public function __construct(private array $prices) {}

    public function cost(string $model, int $inputTokens, int $outputTokens): int
    {
        foreach ($this->prices[$model] ?? [] as $tier) {
            if ($tier['up_to_input_tokens'] === null || $inputTokens <= $tier['up_to_input_tokens']) {
                // Dollars per million tokens is the same number as microdollars per token.
                return (int) ceil(round($inputTokens * $tier['input_usd'] + $outputTokens * $tier['output_usd'], 6));
            }
        }

        throw new InvalidArgumentException("No price is known for the model {$model}. Add it to config/assistant.php.");
    }
}
