<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Evaluation\QuestionSet;
use App\Evaluation\ReportBuilder;
use App\Evaluation\ReportFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eval:report')]
#[Description('Measure all versions on both parts of the question set and save evals/reports')]
final class WriteReport extends Command
{
    public function handle(ReportBuilder $builder, ReportFile $file): int
    {
        foreach ([QuestionSet::DEVELOPMENT, QuestionSet::TEST] as $split) {
            $file->write($builder->build($split, fn (string $version) => $this->line("{$split} {$version}")));
        }

        $this->components->info('Saved evals/reports');

        return self::SUCCESS;
    }
}
