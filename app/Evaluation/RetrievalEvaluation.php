<?php

declare(strict_types=1);

namespace App\Evaluation;

use App\Answering\Outcome;
use App\Knowledge\PassageSearch;
use App\Knowledge\SearchHit;
use App\Knowledge\SearchMode;

/** Measures search alone, without a language model. */
final readonly class RetrievalEvaluation
{
    public function __construct(private PassageSearch $search) {}

    /**
     * @param  list<Question>  $questions
     * @return list<array{mode: string, recall: float, mrr: float, questions: int, k: int}>
     */
    public function run(array $questions, int $k): array
    {
        $questions = array_filter($questions, fn (Question $question): bool => $question->expected === Outcome::Answer);

        return array_map(function (SearchMode $mode) use ($questions, $k): array {
            $recall = 0.0;
            $reciprocalRank = 0.0;

            foreach ($questions as $question) {
                $found = array_map(
                    fn (SearchHit $hit): string => $hit->passage->key,
                    $this->search->search($question->question, $mode, $k),
                );
                $recall += count(array_intersect($question->sources, $found)) / count($question->sources);
                $firstRank = array_find_key($found, fn (string $key): bool => in_array($key, $question->sources, true));
                $reciprocalRank += $firstRank === null ? 0 : 1 / ($firstRank + 1);
            }

            return [
                'mode' => $mode->value,
                'recall' => round($recall / count($questions), 3),
                'mrr' => round($reciprocalRank / count($questions), 3),
                'questions' => count($questions),
                'k' => $k,
            ];
        }, SearchMode::cases());
    }
}
