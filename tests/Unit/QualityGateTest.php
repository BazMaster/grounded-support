<?php

declare(strict_types=1);

use App\Evaluation\QualityGate;

test('the gate finds metrics that got worse', function (int $accuracy, int $falseRefusals, int $problems): void {
    $metrics = [
        'answer_accuracy' => ['passed' => $accuracy, 'total' => 20],
        'false_refusals' => ['passed' => $falseRefusals, 'total' => 20],
    ];
    $limits = ['min_passed' => ['answer_accuracy' => 15], 'max_passed' => ['false_refusals' => 3]];

    expect((new QualityGate)->problems($metrics, $limits))->toHaveCount($problems);
})->with([
    'exactly at the limits' => [15, 3, 0],
    'less accurate' => [14, 3, 1],
    'refuses more' => [15, 4, 1],
    'both' => [0, 20, 2],
]);

test('a missing metric is a problem', function (): void {
    expect((new QualityGate)->problems([], ['min_passed' => ['overall' => 1], 'max_passed' => ['false_refusals' => 1]]))->toHaveCount(2);
});
