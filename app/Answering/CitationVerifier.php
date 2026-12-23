<?php

declare(strict_types=1);

namespace App\Answering;

use App\Ai\AnswerFormat;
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
     * @param  array<string, mixed>  $draft  one statement from the model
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

        $newNumbers = array_diff(Text::numbers($text), Text::numbers($quote.' '.$question));

        if ($newNumbers !== []) {
            return 'the quote does not have the number '.implode(', ', $newNumbers);
        }

        $keywords = Text::keywords($text);
        $known = Text::keywords("{$quote} {$passage->heading} {$passage->document->title} {$question}");

        if ($keywords !== [] && count(array_intersect($keywords, $known)) / count($keywords) < self::MIN_OVERLAP) {
            return 'the statement says something else than the quote';
        }

        return new Statement($text, new Citation($passage, $quote));
    }
}
