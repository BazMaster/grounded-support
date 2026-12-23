<?php

declare(strict_types=1);

namespace App\Answering;

use App\Ai\ModelResponse;
use App\Models\Passage;
use InvalidArgumentException;

/** What the customer gets. The constructor is private, so there are only three ways to make a reply. */
final readonly class Reply
{
    /**
     * @param  list<Statement>  $statements
     * @param  list<Passage>  $options
     */
    private function __construct(
        public Outcome $outcome,
        public array $statements = [],
        public array $options = [],
        public ?string $reason = null,
        public ?ModelResponse $response = null,
    ) {}

    /** @param list<Statement> $statements */
    public static function answer(array $statements, ModelResponse $response): self
    {
        if ($statements === []) {
            throw new InvalidArgumentException('An answer needs at least one statement with a citation.');
        }

        return new self(Outcome::Answer, statements: $statements, response: $response);
    }

    /** @param list<Passage> $options the topics the customer can choose from */
    public static function clarify(array $options, ModelResponse $response): self
    {
        return new self(Outcome::Clarify, options: $options, response: $response);
    }

    /** @param string $reason for reports, not for the customer */
    public static function refuse(string $reason, ?ModelResponse $response = null): self
    {
        return new self(Outcome::Refuse, reason: $reason, response: $response);
    }

    /** The full text of the answer. */
    public function text(): string
    {
        return implode(' ', array_map(fn (Statement $statement): string => $statement->text, $this->statements));
    }
}
