<?php

declare(strict_types=1);

use App\Knowledge\MarkdownReader;

test('a document is split at headings and every section gets a stable key', function (): void {
    $document = (new MarkdownReader)->read('returns', "---\ntitle: Returns\nnote: A note\n---\nIntro.\n\n## Return window\n\n30 days.\nReally.\n\n## Empty\n");

    expect($document->title)->toBe('Returns')
        ->and($document->note)->toBe('A note')
        ->and(array_column($document->sections, 'content', 'key'))->toBe([
            'returns#overview' => 'Intro.',
            'returns#return-window' => '30 days. Really.',
        ]);
});

test('two sections cannot share a key', function (): void {
    (new MarkdownReader)->read('a', "---\ntitle: A\n---\n## Same\n\nOne.\n\n## Same\n\nTwo.");
})->throws(InvalidArgumentException::class, 'two sections');

test('a document without a title is rejected', function (): void {
    (new MarkdownReader)->read('a', 'Just text');
})->throws(InvalidArgumentException::class);

test('a section that does not fit into the prompt is rejected', function (): void {
    (new MarkdownReader)->read('a', "---\ntitle: A\n---\n## Long\n\n".str_repeat('word ', 500));
})->throws(InvalidArgumentException::class, 'too long');

test('a document without second level headings is split into usable overview sections', function (): void {
    $body = str_repeat('Blå tekst. ', 300);
    $reader = new MarkdownReader;
    $document = $reader->read('notes', "---\ntitle: Notes\n---\n".$body);
    $sections = $reader->overviewSections('notes', $document->unheadedText ?? '');

    expect($document->unheadedText)->toBe(trim($body))
        ->and($document->sections)->toBeEmpty()
        ->and($sections)->toHaveCount(2)
        ->and($sections[0]->key)->toBe('notes#overview')
        ->and($sections[1]->key)->toBe('notes#overview-2')
        ->and(implode(' ', array_column($sections, 'content')))->toBe(trim($body));

    foreach ($sections as $section) {
        expect(mb_strlen($section->content))->toBeLessThanOrEqual(2000);
    }
});

test('a document with second level headings is marked as headed', function (): void {
    $document = (new MarkdownReader)->read('notes', "---\ntitle: Notes\n---\n## Overview\nText.");

    expect($document->unheadedText)->toBeNull();
});
