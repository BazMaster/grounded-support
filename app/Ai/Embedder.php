<?php

declare(strict_types=1);

namespace App\Ai;

/** Turns text into vectors. Questions and passages need different prefixes, so they have separate methods. */
interface Embedder
{
    /** @return list<float> */
    public function embedQuestion(string $question): array;

    /**
     * @param  list<array{title: string, text: string}>  $passages
     * @return list<list<float>>
     */
    public function embedPassages(array $passages): array;
}
