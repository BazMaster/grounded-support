<?php

declare(strict_types=1);

test('tests never touch the development database, a model or a key', function (): void {
    expect(config('database.connections.pgsql.database'))->toBe('grounded_test')
        ->and(config('assistant.mode'))->toBe('recorded')
        ->and(config('assistant.paid.enabled'))->toBeFalse()
        ->and(config('ai.providers.ollama.url'))->toBe('http://ollama.invalid')
        ->and(config('ai.providers.anthropic.key'))->toBe('not-a-key');
});
