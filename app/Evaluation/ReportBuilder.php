<?php

declare(strict_types=1);

namespace App\Evaluation;

use App\Answering\AssistantVersion;
use Closure;

/** Measures search and the versions of the assistant on one part of the question set. */
final readonly class ReportBuilder
{
    private const int PASSAGES = 5;

    public function __construct(
        private QuestionSet $questions,
        private RetrievalEvaluation $retrieval,
        private AnswerEvaluation $answers,
    ) {}

    /**
     * @param  ?Closure(string): void  $progress  gets the name of each version before it runs
     * @return array<string, mixed> without date and hardware, so two reports can be compared
     */
    public function build(string $split, ?Closure $progress = null): array
    {
        $questions = $this->questions->split($split);
        $versions = [];
        $failures = [];

        $names = $split === QuestionSet::HOLDOUT
            ? config()->array('assistant.holdout_versions')
            : array_keys(config()->array('assistant.versions'));

        foreach ($names as $name) {
            $progress instanceof Closure && $progress((string) $name);
            $version = AssistantVersion::named((string) $name);
            $results = $this->answers->run($version, $questions);
            $versions[] = $summary = $this->answers->summary($version, $results);

            if ($summary['current']) {
                $failures = array_values(array_filter($results, fn (Result $result): bool => ! $result->passed()));
            }
        }

        return [
            'model' => config()->string('assistant.models.'.config()->string('assistant.provider')),
            'split' => $split,
            'questions' => count($questions),
            'retrieval' => $this->retrieval->run($questions, self::PASSAGES),
            'versions' => $versions,
            'failures' => array_map(fn (Result $result): array => [
                'id' => $result->question->id,
                'type' => $result->question->type,
                'question' => $result->question->question,
                'expected' => $result->question->expected->value,
                'outcome' => $result->reply->outcome->value,
                'reason' => $result->problem,
            ], $failures),
        ];
    }
}
