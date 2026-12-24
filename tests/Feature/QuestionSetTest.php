<?php

declare(strict_types=1);

use App\Evaluation\QuestionSet;
use App\Evaluation\ReportBuilder;

test('every question is well formed and belongs to one known part', function (): void {
    $questions = app(QuestionSet::class)->all();
    $ids = array_column($questions, 'id');
    $texts = array_map(fn (string $text): string => mb_strtolower($text), array_column($questions, 'question'));

    expect(array_unique($ids))->toHaveCount(count($questions))
        ->and(array_unique($texts))->toHaveCount(count($questions))
        ->and(array_values(array_unique(array_column($questions, 'split'))))->toBe(QuestionSet::SPLITS);
});

test('the final questions compare only the released version with the one before it', function (): void {
    modelReturns(['result' => 'no_answer', 'statements' => []]);
    importDocuments(['returns' => "## Window\n\nPots can be returned within 30 days."]);

    $versions = fn (string $split): array => array_column(app(ReportBuilder::class)->build($split)['versions'], 'version');

    expect($versions(QuestionSet::HOLDOUT))->toBe(['v6', 'v8'])
        ->and($versions(QuestionSet::DEVELOPMENT))->toBe(['v1', 'v2', 'v3', 'v4', 'v5', 'v6', 'v7', 'v8', 'v9']);
});
