<?php

declare(strict_types=1);

namespace App\Answering;

use App\Ai\AnswerFormat;
use App\Knowledge\Corpus;
use App\Knowledge\SearchMode;
use InvalidArgumentException;

/** One full set of choices that decides how questions are answered. Versions are listed in config/assistant.php. */
final readonly class AssistantVersion
{
    public function __construct(
        public string $name,
        public string $change,
        public SearchMode $search,
        public Corpus $corpus,
        public AnswerFormat $format,
        public CitationCheck $check,
        public string $prompt,
        public int $passages,
    ) {}

    public static function named(string $name): self
    {
        $settings = config("assistant.versions.{$name}");

        if (! is_array($settings)) {
            throw new InvalidArgumentException("Unknown assistant version: {$name}.");
        }

        return new self($name, ...$settings);
    }

    public static function current(): self
    {
        return self::named(config()->string('assistant.version'));
    }
}
