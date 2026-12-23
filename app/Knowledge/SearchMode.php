<?php

declare(strict_types=1);

namespace App\Knowledge;

enum SearchMode: string
{
    case Keyword = 'keyword';
    case Vector = 'vector';
    case Hybrid = 'hybrid';
}
