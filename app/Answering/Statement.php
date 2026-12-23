<?php

declare(strict_types=1);

namespace App\Answering;

/** One statement of an answer. It cannot exist without a citation. */
final readonly class Statement
{
    public function __construct(
        public string $text,
        public Citation $citation,
    ) {}
}
