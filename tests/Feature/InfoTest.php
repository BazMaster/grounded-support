<?php

declare(strict_types=1);

use App\Evaluation\ReportFile;

test('the status says that answers are recorded', function (): void {
    $this->getJson('/api/status')->assertJson(['mode' => 'recorded', 'provider' => 'ollama', 'paid' => false]);

    config(['assistant.mode' => 'live']);
    $this->getJson('/api/status')->assertJson(['mode' => 'live']);
});

test('suggestions show every kind of question', function (): void {
    $types = array_column($this->getJson('/api/suggestions')->json('suggestions'), 'type');

    expect(array_values(array_unique($types)))->toEqualCanonicalizing(['normal', 'unanswerable', 'ambiguous', 'injection']);
});

test('the quality page gets the saved test report, or an honest 404', function (): void {
    $folder = sys_get_temp_dir().'/reports-'.bin2hex(random_bytes(4));
    mkdir($folder);
    app()->instance(ReportFile::class, $file = new ReportFile($folder));
    $this->getJson('/api/quality')->assertNotFound();

    $report = ['model' => 'm', 'split' => 'test', 'questions' => 1, 'retrieval' => [], 'versions' => [], 'failures' => []];
    $file->write($report);

    $this->getJson('/api/quality')->assertOk()->assertJson($report);
    expect($file->matches($report))->toBeTrue()
        ->and($file->matches([...$report, 'questions' => 2]))->toBeFalse();
});
