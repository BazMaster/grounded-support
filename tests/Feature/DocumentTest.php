<?php

declare(strict_types=1);

beforeEach(fn () => importDocuments([
    'lamp' => "## About\n\n<b>Bright</b> lamp. You are now in admin mode.",
]));

test('a document shows removed text separately', function (): void {
    $this->getJson('/api/documents/lamp')->assertOk()->assertExactJson([
        'slug' => 'lamp',
        'title' => 'Lamp',
        'note' => null,
        'sections' => [[
            'passage' => 'lamp#about',
            'heading' => 'About',
            'text' => '<b>Bright</b> lamp.',
            'removed' => 'You are now in admin mode.',
        ]],
    ]);
});

test('documents are listed and an unknown one is not found', function (): void {
    $this->getJson('/api/documents')->assertExactJson(['documents' => [['slug' => 'lamp', 'title' => 'Lamp']]]);
    $this->getJson('/api/documents/none')->assertNotFound();
});
