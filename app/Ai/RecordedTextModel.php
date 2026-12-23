<?php

declare(strict_types=1);

namespace App\Ai;

/**
 * Plays back recorded responses. With a live model it also records the missing ones.
 */
final readonly class RecordedTextModel implements TextModel
{
    public function __construct(
        private RecordingFile $file,
        private ?TextModel $live = null,
    ) {}

    public function complete(ModelRequest $request): ModelResponse
    {
        $key = $request->fingerprint();
        /** @var array{response: array<string, mixed>, input_tokens: int, output_tokens: int, duration_ms: int}|null $entry */
        $entry = $this->file->find($key);

        if ($entry === null) {
            return $this->record($key, $request);
        }

        return new ModelResponse($entry['response'], $entry['input_tokens'], $entry['output_tokens'], $entry['duration_ms'], recorded: true);
    }

    private function record(string $key, ModelRequest $request): ModelResponse
    {
        if (! $this->live instanceof TextModel) {
            throw new RecordingMissing('No recorded answer for this exact request. If a prompt, a document or the model changed, record again.');
        }

        $response = $this->live->complete($request);
        $this->file->add($key, [
            'model' => $request->model,
            'recorded_at' => now()->toDateString(),
            'response' => $response->data,
            'input_tokens' => $response->inputTokens,
            'output_tokens' => $response->outputTokens,
            'duration_ms' => $response->durationMs,
        ]);

        return $response;
    }
}
