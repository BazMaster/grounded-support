<?php

declare(strict_types=1);

namespace App\Ai;

/**
 * Plays back recorded vectors. With a live source it also records the missing ones.
 */
final readonly class RecordedEmbeddingSource implements EmbeddingSource
{
    public function __construct(
        private RecordingFile $file,
        private string $model,
        private ?EmbeddingSource $live = null,
    ) {}

    public function embed(array $texts): array
    {
        $missing = array_values(array_unique(array_filter(
            $texts,
            fn (string $text): bool => $this->file->find($this->key($text)) === null,
        )));

        if ($missing !== []) {
            $this->record($missing);
        }

        return array_map(function (string $text): array {
            /** @var array{vector: string} $entry */
            $entry = $this->file->find($this->key($text));

            return $this->unpack($entry['vector']);
        }, $texts);
    }

    /** @param list<string> $texts */
    private function record(array $texts): void
    {
        if (! $this->live instanceof EmbeddingSource) {
            throw new RecordingMissing('No recorded embedding for this text. If a document or a question changed, record again.');
        }

        foreach ($this->live->embed($texts) as $index => $vector) {
            // Base64 of 32-bit floats: the precision pgvector uses, and four times smaller than decimal text.
            $this->file->add($this->key($texts[$index]), [
                'text' => mb_strimwidth($texts[$index], 0, 90, '...'),
                'vector' => base64_encode(pack('g*', ...$vector)),
            ]);
        }
    }

    private function key(string $text): string
    {
        return hash('sha256', $this->model."\n".$text);
    }

    /** @return list<float> */
    private function unpack(string $encoded): array
    {
        /** @var array<int, float> $floats */
        $floats = unpack('g*', base64_decode($encoded, true) ?: '');

        return array_values($floats);
    }
}
