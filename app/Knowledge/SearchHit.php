<?php

declare(strict_types=1);

namespace App\Knowledge;

use App\Models\Passage;

final readonly class SearchHit
{
    public function __construct(
        public Passage $passage,
        public float $score,
    ) {}
}
