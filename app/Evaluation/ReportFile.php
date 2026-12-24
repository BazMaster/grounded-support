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
     * True if the saved report has the same content. Date and hardware may differ.
     *
     * @param  array<string, mixed>  $report  from ReportBuilder
     */
    public function matches(array $report): bool
    {
        $saved = array_diff_key($this->read($report['split']) ?? [], ['generated_at' => 0, 'hardware' => 0]);

        return json_encode($saved, JSON_THROW_ON_ERROR) === json_encode($report, JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $report from ReportBuilder */
    public function write(array $report): void
    {
        $split = $report['split'];
        $report = ['generated_at' => now()->toDateString(), 'hardware' => config()->string('assistant.hardware'), ...$report];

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
            'This file is written by `php artisan eval:report`. The totals are small, so one question changes a result by several points. Times also depend on how warm the laptop was, so do not compare versions by them.',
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
