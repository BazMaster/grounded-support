<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Evaluation\QuestionSet;
use App\Evaluation\RetrievalEvaluation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eval:retrieval {--split=dev : dev, test or holdout} {--k=5 : number of passages}')]
#[Description('Measure search alone: recall@k and mean reciprocal rank')]
final class EvaluateRetrieval extends Command
{
    public function handle(QuestionSet $questions, RetrievalEvaluation $evaluation): int
    {
        $rows = $evaluation->run($questions->split((string) $this->option('split')), (int) $this->option('k'));
        $this->table(['Search', 'Recall@k', 'MRR', 'Questions', 'k'], $rows);

        return self::SUCCESS;
    }
}
