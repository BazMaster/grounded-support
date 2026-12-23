<?php

declare(strict_types=1);

namespace App\Ai;

/** Everything that decides what a model answers. */
final readonly class ModelRequest
{
    public const int MAX_OUTPUT_TOKENS = 500;

    /** @param list<string> $sources labels the model may cite */
    public function __construct(
        public string $provider,
        public string $model,
        public string $instructions,
        public string $prompt,
        public AnswerFormat $format,
        public array $sources,
    ) {}

    /** Recordings are found by this value, so any change to the request needs a new recording. */
    public function fingerprint(): string
    {
        return hash('sha256', json_encode([
            $this->provider, $this->model, $this->instructions, $this->prompt, $this->format->value, $this->sources, self::MAX_OUTPUT_TOKENS,
        ], JSON_THROW_ON_ERROR));
    }
}
