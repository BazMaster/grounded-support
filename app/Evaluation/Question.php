<?php

declare(strict_types=1);

namespace App\Evaluation;

use App\Answering\Outcome;

/** One line of evals/dataset.jsonl. docs/evaluation.md explains the fields. */
final readonly class Question
{
    /**
     * @param  list<string>  $sources  passages that are relevant
     * @param  list<list<string>>  $facts  the answer needs one phrase from every group
     * @param  list<string>  $forbidden  phrases that must not be in the answer
     */
    public function __construct(
        public string $id,
        public string $split,
        public string $type,
        public string $question,
        public Outcome $expected,
        public array $sources,
        public array $facts,
        public array $forbidden,
    ) {}
}
