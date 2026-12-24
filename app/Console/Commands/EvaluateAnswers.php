<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Answering\AssistantVersion;
use App\Evaluation\AnswerEvaluation;
use App\Evaluation\QuestionSet;
use App\Evaluation\Result;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eval:answers {versions?* : for example v1 v5; default: the current version} {--split=dev : dev, test or holdout}')]
#[Description('Run the question set, show every answer that is wrong (-v: all answers) and the scores')]
final class EvaluateAnswers extends Command
{
    public function handle(QuestionSet $set, AnswerEvaluation $evaluation): int
    {
        $questions = $set->split((string) $this->option('split'));

        foreach ($this->argument('versions') ?: [config()->string('assistant.version')] as $name) {
            $version = AssistantVersion::named((string) $name);
            $this->components->info("{$version->name}: {$version->change}");
            $summary = $evaluation->summary($version, $evaluation->run($version, $questions, $this->showResult(...)));

            foreach ($summary['metrics'] as $metric => $count) {
                $this->components->twoColumnDetail($metric, "{$count['passed']}/{$count['total']}");
            }

            $this->components->twoColumnDetail('median time', $summary['median_ms'].' ms');
        }

        return self::SUCCESS;
    }

    private function showResult(Result $result): void
    {
        $mark = $result->passed() ? '<info>pass</info>' : '<error>FAIL</error>';
        $this->line("{$mark} {$result->question->id} {$result->question->question}");

        if (! $result->passed()) {
            $this->line("     {$result->problem}");
        }

        if ($this->output->isVerbose()) {
            $this->line("     {$result->reply->outcome->value}: {$result->reply->text()}{$result->reply->reason}");
        }
    }
}
