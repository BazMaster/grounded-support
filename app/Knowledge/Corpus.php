<?php

declare(strict_types=1);

namespace App\Knowledge;

/** Which copy of the documents to search. */
enum Corpus: string
{
    /** Without text that looks like an instruction to an AI. The product always uses this one. */
    case Clean = 'clean';

    /** Unfiltered. Only for measuring what the filter changes. */
    case Raw = 'raw';
}
