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
