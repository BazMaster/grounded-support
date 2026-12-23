<?php

declare(strict_types=1);

namespace App\Answering;

use App\Models\Passage;
use App\Support\Text;
use InvalidArgumentException;

/** A quote that is really in a passage. It cannot be created with any other text. */
final readonly class Citation
{
    public function __construct(
        public Passage $passage,
        public string $quote,
    ) {
        if (trim($quote) === '' || ! str_contains(Text::normalise($passage->content), Text::normalise($quote))) {
            throw new InvalidArgumentException("The quote is not in the passage {$passage->key}.");
        }
    }
}
