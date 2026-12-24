<?php

declare(strict_types=1);

namespace App\Evaluation;

use App\Answering\Outcome;
use InvalidArgumentException;

final readonly class QuestionSet
{
    /** Used while working on prompts and rules. */
    public const string DEVELOPMENT = 'dev';

    /** The published score of v1 to v6. Its failures are known since 0.1.0, so now it is used for tuning too. */
    public const string TEST = 'test';

    /** Used only for the final comparison of a release with the version before it. */
    public const string HOLDOUT = 'holdout';

    public const array SPLITS = [self::DEVELOPMENT, self::TEST, self::HOLDOUT];

    public function __construct(private string $path) {}

    /** @return list<Question> */
    public function split(string $split): array
    {
        $questions = array_values(array_filter($this->all(), fn (Question $question): bool => $question->split === $split));

        return $questions ?: throw new InvalidArgumentException("No questions in the split {$split}.");
    }

    /** @return list<Question> */
    public function all(): array
    {
        $lines = file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_map(function (string $line): Question {
            /** @var array{id: string, split: string, type: string, question: string, expected: string, sources: list<string>, facts: list<list<string>>, forbidden: list<string>} $row */
            $row = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

            return new Question(...[...$row, 'expected' => Outcome::from($row['expected'])]);
        }, $lines);
    }
}
