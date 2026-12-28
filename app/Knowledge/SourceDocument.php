<?php

declare(strict_types=1);

namespace App\Knowledge;

/** A Markdown file split into sections. */
final readonly class SourceDocument
{
    /** @param list<Section> $sections */
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $note,
        public array $sections,
        public ?string $unheadedText,
    ) {}
}
