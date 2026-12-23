<?php

declare(strict_types=1);

namespace App\Ai;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

/** One request to the Laravel AI SDK. It has no tools and no memory. */
#[MaxTokens(ModelRequest::MAX_OUTPUT_TOKENS)]
#[Temperature(0.0)]
#[Timeout(300)]
final class SupportAgent implements Agent, HasProviderOptions, HasStructuredOutput
{
    use Promptable;

    public function __construct(private readonly ModelRequest $request) {}

    public function instructions(): string
    {
        return $this->request->instructions;
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        $evidence = match ($this->request->format) {
            AnswerFormat::Quote => [
                'source' => $schema->string()->enum($this->request->sources)->required(),
                'quote' => $schema->string()->required(),
            ],
            AnswerFormat::SentenceNumber => [
                'source' => $schema->string()->enum($this->request->sources)->required(),
            ],
        };

        return [
            'result' => $schema->string()->enum(['answer', 'no_answer', 'unclear'])->required(),
            'statements' => $schema->array()->items(
                $schema->object([...$evidence, 'text' => $schema->string()->required()])->withoutAdditionalProperties(),
            )->max(4)->required(),
        ];
    }

    /** @return array<string, mixed> */
    public function providerOptions(Lab|string $provider): array
    {
        // Same seed and no hidden reasoning: repeatable and faster on a CPU.
        return $provider === Lab::Ollama ? ['seed' => 7, 'num_ctx' => 4096, 'think' => false] : [];
    }
}
