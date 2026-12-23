<?php

declare(strict_types=1);

namespace App\Knowledge;

use App\Ai\Embedder;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Replaces everything in the search index with the Markdown files of one folder. */
final readonly class KnowledgeImporter
{
    public function __construct(
        private MarkdownReader $reader,
        private InstructionFilter $filter,
        private Embedder $embedder,
    ) {}

    /** @return array{documents: int, passages: int, filtered: int} */
    public function import(string $folder): array
    {
        $files = glob($folder.'/*.md') ?: throw new RuntimeException("No Markdown files in {$folder}.");
        $documents = array_map(
            fn (string $file): SourceDocument => $this->reader->read(basename($file, '.md'), (string) file_get_contents($file)),
            $files,
        );
        $rows = array_merge(...array_map($this->rows(...), $documents));

        // All embeddings are ready before the old index is removed.
        $vectors = $this->embedder->embedPassages(array_map(
            fn (array $row): array => ['title' => $row['title'].' - '.$row['heading'], 'text' => $row['content']],
            $rows,
        ));

        DB::transaction(function () use ($documents, $rows, $vectors): void {
            Document::query()->delete();
            $models = [];

            foreach ($documents as $document) {
                $models[$document->slug] = Document::query()->create([
                    'slug' => $document->slug, 'title' => $document->title, 'note' => $document->note,
                ]);
            }

            foreach ($rows as $index => $row) {
                $document = $models[$row['slug']];
                unset($row['slug'], $row['title']);
                $document->passages()->create([...$row, 'embedding' => $vectors[$index]]);
            }
        });

        $clean = array_filter($rows, fn (array $row): bool => $row['corpus'] === Corpus::Clean);

        return [
            'documents' => count($documents),
            'passages' => count($clean),
            'filtered' => count(array_filter($clean, fn (array $row): bool => $row['removed'] !== null)),
        ];
    }

    /** @return list<array{slug: string, title: string, key: string, corpus: Corpus, position: int, heading: string, content: string, removed: ?string}> */
    private function rows(SourceDocument $document): array
    {
        $rows = [];

        foreach ($document->sections as $position => $section) {
            [$kept, $removed] = $this->filter->split($section->content);

            $row = [
                'slug' => $document->slug,
                'title' => $document->title,
                'key' => $section->key,
                'position' => $position,
                'heading' => $section->heading,
            ];
            $rows[] = [...$row, 'corpus' => Corpus::Clean, 'content' => $kept, 'removed' => $removed];
            $rows[] = [...$row, 'corpus' => Corpus::Raw, 'content' => $section->content, 'removed' => null];
        }

        return $rows;
    }
}
