<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Ai\Embedder;
use App\Support\Text;

/** Texts with the same words get close vectors. Enough to test search without a model. */
final class WordEmbedder implements Embedder
{
    public function embedQuestion(string $question): array
    {
        return $this->vector($question);
    }

    public function embedPassages(array $passages): array
    {
        return array_map(fn (array $passage): array => $this->vector($passage['title'].' '.$passage['text']), $passages);
    }

    /** @return list<float> */
    private function vector(string $text): array
    {
        $vector = array_fill(0, 768, 0.001);

        foreach (Text::keywords($text) as $word) {
            $vector[crc32($word) % 768] += 1.0;
        }

        return $vector;
    }
}
