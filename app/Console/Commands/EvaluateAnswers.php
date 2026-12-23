<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Answering\AssistantVersion;
use App\Evaluation\AnswerEvaluation;
use App\Evaluation\QuestionSet;
use App\Evaluation\ReportFile;
use App\Evaluation\Result;
use App\Evaluation\RetrievalEvaluation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('eval:answers {versions?* : for example v1 v5; default: the current version} {--split=dev : dev or test} {--write : save evals/reports with all versions}')]
#[Description('Run the question set and score the answers')]
final class EvaluateAnswers extends Command
{
    public function handle(QuestionSet $set, AnswerEvaluation $evaluation, RetrievalEvaluation $retrieval, ReportFile $report): int
    {
        $split = (string) $this->option('split');
        $questions = $set->split($split);
        $names = $this->option('write')
            ? array_keys(config()->array('assistant.versions'))
            : ($this->argument('versions') ?: [config()->string('assistant.version')]);

        $summaries = [];
        $current = [];

        foreach ($names as $name) {
            $version = AssistantVersion::named((string) $name);
            $this->components->info("{$version->name}: {$version->change}");

            $results = $evaluation->run($version, $questions, $this->showResult(...));
            $summaries[] = $summary = $evaluation->summary($version, $results);
            $current = $summary['current'] ? $results : $current;
            $this->showSummary($summary);
        }

        if ($this->option('write')) {
            $report->write($split, $questions, $retrieval->run($questions, 5), $summaries, $current);
            $this->components->info("Saved evals/reports/{$split}.json and {$split}.md");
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

    /** @param array<string, mixed> $summary */
    private function showSummary(array $summary): void
    {
        foreach ($summary['metrics'] as $name => $count) {
            $this->components->twoColumnDetail($name, "{$count['passed']}/{$count['total']}");
        }

        $this->components->twoColumnDetail('median time', $summary['median_ms'].' ms');
    }
}
