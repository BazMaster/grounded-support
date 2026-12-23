<?php

declare(strict_types=1);

namespace App\Ai;

/** Where vectors come from: a running model or a recording. */
interface EmbeddingSource
{
    /**
     * @param  list<string>  $texts
     * @return list<list<float>> in the same order
     */
    public function embed(array $texts): array;
}
