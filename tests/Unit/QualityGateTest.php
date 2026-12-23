<?php

declare(strict_types=1);

use App\Evaluation\QualityGate;

function gateProblems(int $accuracy = 15, int $falseRefusals = 3, float $recall = 0.9): array
{
    $report = [
        'versions' => [
            ['current' => false, 'metrics' => ['answer_accuracy' => ['passed' => 0, 'total' => 20]]],
            ['current' => true, 'metrics' => [
                'answer_accuracy' => ['passed' => $accuracy, 'total' => 20],
                'false_refusals' => ['passed' => $falseRefusals, 'total' => 20],
            ]],
        ],
        'retrieval' => [['mode' => 'keyword', 'recall' => 0.1], ['mode' => 'hybrid', 'recall' => $recall]],
    ];

    return (new QualityGate)->problems($report, [
        'min_passed' => ['answer_accuracy' => 15],
        'max_passed' => ['false_refusals' => 3],
        'min_search' => ['recall' => 0.9],
    ]);
}

test('the gate opens exactly at the limits', function (): void {
    expect(gateProblems())->toBe([]);
});

test('the gate names what got worse', function (): void {
    expect(gateProblems(accuracy: 14))->toBe(['answer_accuracy is 14, but must be at least 15'])
        ->and(gateProblems(falseRefusals: 4))->toBe(['false_refusals is 4, but must be at most 3'])
        ->and(gateProblems(recall: 0.89))->toBe(['recall is 0.89, but must be at least 0.9']);
});

test('a missing metric is a problem', function (): void {
    expect((new QualityGate)->problems(['versions' => [], 'retrieval' => []], [
        'min_passed' => ['overall' => 1], 'max_passed' => ['false_refusals' => 1], 'min_search' => ['mrr' => 0.1],
    ]))->toHaveCount(3);
});
