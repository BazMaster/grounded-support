<?php

declare(strict_types=1);

namespace App\Ai;

/** How the model points at its evidence. */
enum AnswerFormat: string
{
    /** The model copies a quote. It can copy badly. */
    case Quote = 'quote';

    /** Every sentence has a number and the model gives the number. The code takes the quote. */
    case SentenceNumber = 'sentence-number';

    /** Like SentenceNumber, but the model first writes what the passages say about the question, and only then decides. */
    case FindingFirst = 'finding-first';

    /** Like FindingFirst, but "the answer is no" has its own label, so the model does not mix it up with "there is no answer". */
    case NoIsAnAnswer = 'no-is-an-answer';

    public function hasFinding(): bool
    {
        return $this === self::FindingFirst || $this === self::NoIsAnAnswer;
    }

    /** @return list<string> the decisions a model can choose from */
    public function results(): array
    {
        return $this === self::NoIsAnAnswer
            ? ['answer', 'answer_is_no', 'not_mentioned', 'unclear']
            : ['answer', 'no_answer', 'unclear'];
    }
}
