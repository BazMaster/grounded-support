<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Answering\AssistantVersion;
use App\Evaluation\AnswerEvaluation;
use App\Evaluation\QualityGate;
use App\Evaluation\QuestionSet;
use App\Evaluation\ReportFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eval:gate')]
#[Description('Fail if the current version is worse than evals/thresholds.json or differs from the saved report')]
final class CheckQuality extends Command
{
    public function handle(QuestionSet $set, AnswerEvaluation $evaluation, QualityGate $gate, ReportFile $reports): int
    {
        $version = AssistantVersion::current();
        $summary = $evaluation->summary($version, $evaluation->run($version, $set->split(QuestionSet::TEST)));
        $limits = json_decode((string) file_get_contents(config()->string('assistant.thresholds_path')), true, flags: JSON_THROW_ON_ERROR);

        $problems = $gate->problems($summary['metrics'], $limits);
        $saved = array_find(
            $reports->read(QuestionSet::TEST)['versions'] ?? [],
            fn (array $saved): bool => $saved['version'] === $version->name,
        );

        // The saved report is what the quality page and the README show, so it has to be the truth.
        if (($saved['metrics'] ?? null) !== $summary['metrics']) {
            $problems[] = 'evals/reports/test.json is out of date: run eval:answers --split=test --write';
        }

        foreach ($summary['metrics'] as $name => $count) {
            $this->components->twoColumnDetail($name, "{$count['passed']}/{$count['total']}");
        }

        array_map($this->components->error(...), $problems);

        return $problems === [] ? self::SUCCESS : self::FAILURE;
    }
}
