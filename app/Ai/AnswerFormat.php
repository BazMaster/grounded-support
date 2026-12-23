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
}
