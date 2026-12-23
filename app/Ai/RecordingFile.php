<?php

declare(strict_types=1);

namespace App\Ai;

use RuntimeException;

/** A JSON Lines file of recorded responses, one per line, found by key. */
final class RecordingFile
{
    /** @var array<string, array<string, mixed>>|null */
    private ?array $entries = null;

    public function __construct(private readonly string $path) {}

    /** @return array<string, mixed>|null */
    public function find(string $key): ?array
    {
        return $this->entries()[$key] ?? null;
    }

    /** @param array<string, mixed> $entry */
    public function add(string $key, array $entry): void
    {
        $this->entries();
        $line = json_encode(['key' => $key, ...$entry], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (file_put_contents($this->path, $line."\n", FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException("Cannot write {$this->path}.");
        }

        $this->entries[$key] = $entry;
    }

    /** @return array<string, array<string, mixed>> */
    private function entries(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }

        $this->entries = [];

        foreach (is_file($this->path) ? (file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [] as $line) {
            /** @var array<string, mixed> $entry */
            $entry = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $this->entries[(string) $entry['key']] = $entry;
        }

        return $this->entries;
    }
}
