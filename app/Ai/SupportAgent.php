<?php

declare(strict_types=1);

namespace App\Ai;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\ObjectSchema;
use Laravel\Ai\Promptable;

/** One request to the Laravel AI SDK. It has no tools and no memory. */
#[MaxTokens(ModelRequest::MAX_OUTPUT_TOKENS)]
#[Temperature(self::TEMPERATURE)]
#[Timeout(300)]
final class SupportAgent implements Agent, HasProviderOptions, HasStructuredOutput
{
    use Promptable;

    private const float TEMPERATURE = 0.0;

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
            AnswerFormat::SentenceNumber, AnswerFormat::FindingFirst, AnswerFormat::NoIsAnAnswer => [
                'source' => $schema->string()->enum($this->request->sources)->required(),
            ],
        };

        // A model writes the fields in this order. The finding is a note for the model itself: nobody sees it.
        $finding = $this->request->format->hasFinding() ? ['finding' => $schema->string()->required()] : [];

        return [
            ...$finding,
            'result' => $schema->string()->enum($this->request->format->results())->required(),
            'statements' => $schema->array()->items(
                $schema->object([...$evidence, 'text' => $schema->string()->required()])->withoutAdditionalProperties(),
            )->max(4)->required(),
        ];
    }

    /** @return array<string, mixed> */
    public function providerOptions(Lab|string $provider): array
    {
        // No hidden reasoning: it is slow on a CPU, and a paid provider counts it as output.
        return match ($provider) {
            Lab::Ollama => ['seed' => 7, 'num_ctx' => 4096, 'think' => false],
            Lab::Anthropic => ['thinking' => ['type' => 'disabled']],
            default => [],
        };
    }

    /**
     * Everything the model gets besides the texts. A recording is valid only for the same settings.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return [
            'max_tokens' => ModelRequest::MAX_OUTPUT_TOKENS,
            'temperature' => self::TEMPERATURE,
            'options' => $this->providerOptions(Lab::from($this->request->provider)),
            'schema' => (new ObjectSchema($this->schema(new JsonSchemaTypeFactory)))->toSchema(),
        ];
    }
}
