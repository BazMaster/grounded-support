<?php

declare(strict_types=1);

use App\Models\Handoff;

test('a question is passed to a person and gets a reference', function (): void {
    $reference = $this->postJson('/api/handoffs', ['question' => 'Do you sell bicycles?', 'note' => 'A red one'])
        ->assertCreated()
        ->json('reference');

    expect($reference)->toMatch('/^QM-[A-Z0-9]{8}$/')
        ->and(Handoff::query()->sole())->question->toBe('Do you sell bicycles?')->note->toBe('A red one');

    $this->artisan('handoffs:list')->expectsOutputToContain($reference)->assertSuccessful();
});

test('a handoff needs a question', function (): void {
    $this->postJson('/api/handoffs', ['note' => 'x'])->assertStatus(422);
    expect(Handoff::query()->count())->toBe(0);
});

test('handoffs can be filtered by date before applying the limit', function (): void {
    $records = [
        ['QM-PREV0001', '2026-12-22 23:59:59', 'Previous day'],
        ['QM-START001', '2026-12-23 00:00:00', 'Start of day'],
        ['QM-END00001', '2026-12-23 23:59:59', 'End of day'],
        ['QM-NEXT0001', '2026-12-24 00:00:00', 'Next day'],
    ];

    foreach ($records as [$reference, $date, $question]) {
        Handoff::query()->create([
            'reference' => $reference,
            'created_at' => $date,
            'question' => $question,
        ]);
    }

    $this->artisan('handoffs:list', ['--date' => '2026-12-23'])
        ->expectsTable(['Reference', 'Time (UTC)', 'Question', 'Note'], [
            ['QM-END00001', '2026-12-23 23:59:59', 'End of day', ''],
            ['QM-START001', '2026-12-23 00:00:00', 'Start of day', ''],
        ])
        ->assertSuccessful();

    $this->artisan('handoffs:list', ['--date' => '2026-12-23', '--limit' => 1])
        ->expectsTable(['Reference', 'Time (UTC)', 'Question', 'Note'], [
            ['QM-END00001', '2026-12-23 23:59:59', 'End of day', ''],
        ])
        ->assertSuccessful();
});

test('an empty list says so instead of showing an empty table', function (): void {
    $this->artisan('handoffs:list')->expectsOutputToContain('No handoffs to show.')->assertSuccessful();

    $this->travelTo('2026-12-23 12:00:00');
    $this->postJson('/api/handoffs', ['question' => 'Do you sell bicycles?'])->assertCreated();

    $this->artisan('handoffs:list', ['--date' => '2026-12-24'])
        ->expectsOutputToContain('No handoffs to show for 2026-12-24 (UTC).')
        ->doesntExpectOutputToContain('bicycles')
        ->assertSuccessful();
    $this->artisan('handoffs:list', ['--date' => '2026-12-23'])->expectsOutputToContain('bicycles')->assertSuccessful();
});

test('invalid handoff dates are rejected', function (?string $date): void {
    $this->artisan('handoffs:list', ['--date' => $date])
        ->expectsOutputToContain('Invalid date. Use YYYY-MM-DD.')
        ->assertExitCode(2);
})->with([
    ['2026-02-30'],
    ['2026-13-01'],
    ['2026-12-3'],
    ['23/12/2026'],
    ['0000-01-01'],
    [''],
    [null],
]);
