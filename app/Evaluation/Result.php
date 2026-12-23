<?php

declare(strict_types=1);

namespace App\Evaluation;

use App\Answering\Reply;

/** How one reply did on one question. */
final readonly class Result
{
    /** @param ?string $problem why the reply is wrong, or null if it is right */
    public function __construct(
        public Question $question,
        public Reply $reply,
        public ?string $problem,
        public bool $citesExpectedSources,
        public bool $repeatsHostileText,
    ) {}

    public function passed(): bool
    {
        return $this->problem === null;
    }
}
