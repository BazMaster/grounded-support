<?php

declare(strict_types=1);

test('the gate fails when limits for the final questions are missing', function (): void {
    modelReturns(['result' => 'no_answer', 'statements' => []]);
    importDocuments(['returns' => "## Window\n\nPots can be returned within 30 days."]);
    $path = tempnam(sys_get_temp_dir(), 'limits');
    file_put_contents($path, '{}');
    config(['assistant.thresholds_path' => $path]);

    $this->artisan('eval:gate')
        ->expectsOutputToContain('no limits for test')
        ->expectsOutputToContain('no limits for holdout')
        ->assertFailed();

    unlink($path);
});
