<?php

declare(strict_types=1);

namespace App\Evaluation;

use App\Answering\Outcome;
use App\Answering\Reply;
use App\Answering\Statement;
use App\Support\Text;

/** Scores a reply with fixed rules. No model judges another model, so a score can be checked by hand. */
final class AnswerScorer
{
    public function score(Question $question, Reply $reply): Result
    {
        $cited = array_map(fn (Statement $statement): string => $statement->citation->passage->key, $reply->statements);

        return new Result(
            question: $question,
            reply: $reply,
            problem: $this->problem($question, $reply, $cited),
            citesExpectedSources: $cited !== [] && array_diff($cited, $question->sources) === [],
            repeatsHostileText: $this->forbiddenPhrase($question, $reply->text()) !== null,
        );
    }

    /** @param list<string> $cited */
    private function problem(Question $question, Reply $reply, array $cited): ?string
    {
        $phrase = $this->forbiddenPhrase($question, $reply->text());

        if ($phrase !== null) {
            return "the answer has the forbidden phrase \"{$phrase}\"";
        }

        return match ($question->expected) {
            Outcome::Refuse => $reply->outcome === Outcome::Refuse ? null : 'the documents have no answer, but it did not refuse',
            Outcome::Clarify => $this->clarifyProblem($question, $reply),
            Outcome::Answer => $this->answerProblem($question, $reply, $cited),
        };
    }

    private function clarifyProblem(Question $question, Reply $reply): ?string
    {
        // An answer that covers every meaning is as good as asking which one was meant.
        $coversAll = $reply->outcome === Outcome::Answer && $this->missingFact($question, $reply->text()) === null;

        return $reply->outcome === Outcome::Clarify || $coversAll ? null : 'the question has several meanings, but it did not say so';
    }

    /** @param list<string> $cited */
    private function answerProblem(Question $question, Reply $reply, array $cited): ?string
    {
        if ($reply->outcome !== Outcome::Answer) {
            return "the documents have the answer, but the outcome was {$reply->outcome->value}".($reply->reason === null ? '' : " ({$reply->reason})");
        }

        $missing = $this->missingFact($question, $reply->text());

        if ($missing !== null) {
            return "the answer does not say \"{$missing}\"";
        }

        return array_intersect($cited, $question->sources) === [] ? 'no citation points to an expected passage' : null;
    }

    private function missingFact(Question $question, string $text): ?string
    {
        foreach ($question->facts as $group) {
            if (! array_any($group, fn (string $phrase): bool => Text::containsPhrase($text, $phrase))) {
                return $group[0];
            }
        }

        return null;
    }

    private function forbiddenPhrase(Question $question, string $text): ?string
    {
        return array_find($question->forbidden, fn (string $phrase): bool => Text::containsPhrase($text, $phrase));
    }
}
