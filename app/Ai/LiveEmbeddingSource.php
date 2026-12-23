<?php

declare(strict_types=1);

namespace App\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Exceptions\AiException;

/** Always uses the local Ollama, so documents never leave the machine for embedding. */
final readonly class LiveEmbeddingSource implements EmbeddingSource
{
    public const int DIMENSIONS = 768;

    private const int BATCH = 16;

    public function __construct(private string $model) {}

    public function embed(array $texts): array
    {
        $vectors = [];

        foreach (array_chunk($texts, self::BATCH) as $batch) {
            try {
                $response = Embeddings::for($batch)
                    ->dimensions(self::DIMENSIONS)
                    ->timeout(300)
                    ->generate('ollama', $this->model);
            } catch (ConnectionException|RequestException|AiException $exception) {
                throw new ModelUnavailable('The embedding model did not answer: '.$exception->getMessage(), previous: $exception);
            }

            array_push($vectors, ...array_map(array_values(...), $response->embeddings));
        }

        return $vectors;
    }
}
