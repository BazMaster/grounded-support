<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Evaluation\QualityGate;
use App\Evaluation\QuestionSet;
use App\Evaluation\ReportBuilder;
use App\Evaluation\ReportFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eval:gate')]
#[Description('Measure again and fail if quality is below evals/thresholds.json or the saved reports are not true')]
final class CheckQuality extends Command
{
    public function handle(ReportBuilder $builder, QualityGate $gate, ReportFile $file): int
    {
        $problems = [];

        foreach ([QuestionSet::DEVELOPMENT, QuestionSet::TEST] as $split) {
            $report = $builder->build($split);

            // The saved report is what the quality page and the README show.
            if (! $file->matches($report)) {
                $problems[] = "evals/reports/{$split}.json is not true any more. Run eval:report and look at the difference.";
            }

            if ($split === QuestionSet::TEST) {
                $limits = json_decode((string) file_get_contents(config()->string('assistant.thresholds_path')), true, flags: JSON_THROW_ON_ERROR);
                array_push($problems, ...$gate->problems($report, $limits));
            }
        }

        array_map($this->components->error(...), $problems);

        if ($problems === []) {
            $this->components->info('Quality is within the limits and the saved reports are true.');
        }

        return $problems === [] ? self::SUCCESS : self::FAILURE;
    }
}
