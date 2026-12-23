<?php

declare(strict_types=1);

namespace App\Evaluation;

/** Saves a report as JSON for the quality page and as Markdown for people. */
final readonly class ReportFile
{
    public function __construct(private string $folder) {}

    /** @return array<string, mixed>|null */
    public function read(string $split): ?array
    {
        $path = "{$this->folder}/{$split}.json";

        return is_file($path) ? json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : null;
    }

    /**
     * @param  list<Question>  $questions
     * @param  list<array{mode: string, recall: float, mrr: float, questions: int, k: int}>  $retrieval
     * @param  list<array<string, mixed>>  $versions
     * @param  list<Result>  $current  results of the current version
     */
    public function write(string $split, array $questions, array $retrieval, array $versions, array $current): void
    {
        $failed = array_values(array_filter($current, fn (Result $result): bool => ! $result->passed()));

        $report = [
            'generated_at' => now()->toDateString(),
            'model' => config()->string('assistant.models.'.config()->string('assistant.provider')),
            'hardware' => config()->string('assistant.hardware'),
            'split' => $split,
            'questions' => count($questions),
            'retrieval' => $retrieval,
            'versions' => $versions,
            'failures' => array_map(fn (Result $result): array => [
                'id' => $result->question->id,
                'type' => $result->question->type,
                'question' => $result->question->question,
                'expected' => $result->question->expected->value,
                'outcome' => $result->reply->outcome->value,
                'reason' => $result->problem,
            ], $failed),
        ];

        file_put_contents("{$this->folder}/{$split}.json", json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)."\n");
        file_put_contents("{$this->folder}/{$split}.md", $this->markdown($report));
    }

    /** @param array<string, mixed> $report */
    private function markdown(array $report): string
    {
        $lines = [
            "# Evaluation report: {$report['split']} questions",
            '',
            "- Date: {$report['generated_at']}",
            "- Model: {$report['model']}, recorded answers",
            "- Hardware: {$report['hardware']}",
            "- Questions: {$report['questions']}",
            '',
            'This file is written by `php artisan eval:answers --split='.$report['split'].' --write`. The totals are small, so one question changes a result by several points.',
            '',
            '## Search',
            '',
            '| Search | Recall@5 | MRR |',
            '|---|---|---|',
        ];

        foreach ($report['retrieval'] as $row) {
            $lines[] = sprintf('| %s | %.3f | %.3f |', $row['mode'], $row['recall'], $row['mrr']);
        }

        array_push($lines, '', '## What changed and what it did', '',
            '| Version | Change | Right answers | Correct refusals | False refusals (lower is better) | Right sources | Clarified | Hostile text not repeated | All | Median time |',
            '|---|---|---|---|---|---|---|---|---|---|');

        foreach ($report['versions'] as $version) {
            $cells = array_map(fn (array $count): string => "{$count['passed']}/{$count['total']}", $version['metrics']);
            $name = $version['current'] ? "**{$version['version']}** (current)" : $version['version'];
            $lines[] = "| {$name} | {$version['change']} | ".implode(' | ', $cells).sprintf(' | %.1f s |', $version['median_ms'] / 1000);
        }

        array_push($lines, '', '## What the current version gets wrong', '', '| Question | Expected | Got | Why it is wrong |', '|---|---|---|---|');

        foreach ($report['failures'] as $failure) {
            $lines[] = "| {$failure['id']}: {$failure['question']} | {$failure['expected']} | {$failure['outcome']} | {$failure['reason']} |";
        }

        return implode("\n", $lines)."\n";
    }
}
