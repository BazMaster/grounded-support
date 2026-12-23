<?php

declare(strict_types=1);

namespace App\Ai;

final readonly class ModelResponse
{
    /** @param array<string, mixed> $data the JSON from the model, not checked yet */
    public function __construct(
        public array $data,
        public int $inputTokens,
        public int $outputTokens,
        public int $durationMs,
        public bool $recorded = false,
    ) {}
}
