<?php

declare(strict_types=1);

namespace App\Answering;

use App\Ai\AnswerFormat;
use App\Models\Passage;
use App\Support\Text;

/**
 * Checks each statement of the model with fixed rules. It does not ask a model.
 * It proves where a statement comes from; it cannot fully prove that the statement is true.
 */
final class CitationVerifier
{
    /** Part of the statement's keywords that must be in the quote, the headings or the question. */
    private const float MIN_OVERLAP = 0.5;

    /**
     * @param  array<string, mixed>  $draft one statement from the model
     * @return Statement|string the checked statement, or the reason why it failed
     */
    public function verify(array $draft, Evidence $evidence, string $question, CitationCheck $check): Statement|string
    {
        $text = is_string($draft['text'] ?? null) ? trim($draft['text']) : '';
        $source = $evidence->find(is_scalar($draft['source'] ?? null) ? (string) $draft['source'] : '');

        if ($text === '') {
            return 'the statement is empty';
        }

        if ($source === null) {
            return 'the cited source was not given to the model';
        }

        [$passage, $quote] = $source;

        if ($check === CitationCheck::PassageExists) {
            return new Statement($text, new Citation($passage, $quote));
        }

        if ($evidence->format === AnswerFormat::Quote) {
            $quote = is_string($draft['quote'] ?? null) ? trim($draft['quote'], " \n\"'") : '';

            if (count(Text::keywords($quote)) < 2 || ! str_contains(Text::normalise($passage->content), Text::normalise($quote))) {
                return 'the quote is not in the cited passage';
            }
        }

        $problem = $this->disagreement($text, $quote, $passage, $question);

        if ($problem !== null && $check === CitationCheck::FullSamePassage) {
            $quote = $this->betterSentence($text, $passage, $question);
            $problem = $quote === null ? $problem : null;
        }

        return $problem ?? new Statement($text, new Citation($passage, (string) $quote));
    }

    /** Says why the quote does not support the statement, or null if it does. */
    private function disagreement(string $text, string $quote, Passage $passage, string $question): ?string
    {
        $newNumbers = array_diff(Text::numbers($text), Text::numbers($quote.' '.$question));

        if ($newNumbers !== []) {
            return 'the quote does not have the number '.implode(', ', $newNumbers);
        }

        $known = "{$quote} {$passage->heading} {$passage->document->title} {$question}";

        return $this->overlap($text, $known) < self::MIN_OVERLAP ? 'the statement says something else than the quote' : null;
    }

    /** The sentence of the passage that has most words of the statement and passes the same check. */
    private function betterSentence(string $text, Passage $passage, string $question): ?string
    {
        $sentences = array_filter(
            Text::sentences($passage->content),
            fn (string $sentence): bool => $this->disagreement($text, $sentence, $passage, $question) === null,
        );
        usort($sentences, fn (string $a, string $b): int => $this->overlap($text, $b) <=> $this->overlap($text, $a));

        return $sentences[0] ?? null;
    }

    /** Part of the keywords of the first text that are also in the second one. */
    private function overlap(string $text, string $other): float
    {
        $keywords = Text::keywords($text);

        return $keywords === [] ? 1.0 : count(array_intersect($keywords, Text::keywords($other))) / count($keywords);
    }
}
