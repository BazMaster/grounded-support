<?php

declare(strict_types=1);

namespace App\Answering;

enum CitationCheck: string
{
    /** Only: the cited passage exists. Kept to measure what the full check changes. */
    case PassageExists = 'passage-exists';

    /** The quote is in the passage, and the statement agrees with the quote. */
    case Full = 'full';

    /** Like Full, but if the cited sentence does not fit, another sentence of the same passage may. */
    case FullSamePassage = 'full-same-passage';
}
