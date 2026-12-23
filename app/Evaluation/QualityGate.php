<?php

declare(strict_types=1);

namespace App\Evaluation;

/** Compares the measured quality with the limits in evals/thresholds.json. */
final class QualityGate
{
    /**
     * @param  array<string, array{passed: int, total: int}>  $metrics
     * @param  array{min_passed: array<string, int>, max_passed: array<string, int>}  $limits
     * @return list<string> problems; empty means that the quality is good enough
     */
    public function problems(array $metrics, array $limits): array
    {
        $problems = [];

        foreach ($limits['min_passed'] as $name => $least) {
            if (($metrics[$name]['passed'] ?? -1) < $least) {
                $problems[] = "{$name} is ".($metrics[$name]['passed'] ?? 'missing').", but must be at least {$least}";
            }
        }

        foreach ($limits['max_passed'] as $name => $most) {
            if (($metrics[$name]['passed'] ?? PHP_INT_MAX) > $most) {
                $problems[] = "{$name} is ".($metrics[$name]['passed'] ?? 'missing').", but must be at most {$most}";
            }
        }

        return $problems;
    }
}
