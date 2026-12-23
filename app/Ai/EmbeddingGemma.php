<?php

declare(strict_types=1);

namespace App\Ai;

/**
 * Adds the prefixes that the EmbeddingGemma model card asks for:
 * https://ai.google.dev/gemma/docs/embeddinggemma/model_card
 */
final readonly class EmbeddingGemma implements Embedder
{
    public function __construct(private EmbeddingSource $source) {}

    public function embedQuestion(string $question): array
    {
        return $this->source->embed(['task: search result | query: '.$question])[0];
    }

    public function embedPassages(array $passages): array
    {
        return $this->source->embed(array_map(
            fn (array $passage): string => "title: {$passage['title']} | text: {$passage['text']}",
            $passages,
        ));
    }
}
