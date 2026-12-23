<?php

declare(strict_types=1);

namespace App\Evaluation;

/** Compares the current version and the search in a report with the limits in evals/thresholds.json. */
final class QualityGate
{
    /**
     * @param  array<string, mixed>  $report
     * @param  array{min_passed: array<string, int>, max_passed: array<string, int>, min_search: array<string, float>}  $limits
     * @return list<string> problems; empty means that the quality is good enough
     */
    public function problems(array $report, array $limits): array
    {
        $current = array_find($report['versions'], fn (array $version): bool => $version['current']);
        $passed = array_map(fn (array $count): int => $count['passed'], $current['metrics'] ?? []);
        $search = array_find($report['retrieval'], fn (array $row): bool => $row['mode'] === 'hybrid') ?? [];

        return [
            ...$this->below($passed, $limits['min_passed']),
            ...$this->below($search, $limits['min_search']),
            ...$this->above($passed, $limits['max_passed']),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, int|float>  $limits
     * @return list<string>
     */
    private function below(array $values, array $limits): array
    {
        $low = array_filter($limits, fn (int|float $limit, string $name): bool => ! isset($values[$name]) || $values[$name] < $limit, ARRAY_FILTER_USE_BOTH);

        return array_map(fn (string $name): string => "{$name} is ".($values[$name] ?? 'missing').", but must be at least {$low[$name]}", array_keys($low));
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, int|float>  $limits
     * @return list<string>
     */
    private function above(array $values, array $limits): array
    {
        $high = array_filter($limits, fn (int|float $limit, string $name): bool => ! isset($values[$name]) || $values[$name] > $limit, ARRAY_FILTER_USE_BOTH);

        return array_map(fn (string $name): string => "{$name} is ".($values[$name] ?? 'missing').", but must be at most {$high[$name]}", array_keys($high));
    }
}
