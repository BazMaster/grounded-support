<?php

declare(strict_types=1);

namespace App\Knowledge;

final readonly class Section
{
    public function __construct(
        public string $key,
        public string $heading,
        public string $content,
    ) {}
}
