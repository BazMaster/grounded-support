<?php

declare(strict_types=1);

namespace App\Answering;

enum Outcome: string
{
    case Answer = 'answer';
    case Clarify = 'clarify';
    case Refuse = 'refuse';
}
