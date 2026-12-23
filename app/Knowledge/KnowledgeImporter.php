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

    /**
     * @param  bool  $withRaw  also keep an unfiltered copy, which only the evaluation of old versions needs
     * @return array{documents: int, passages: int, removed: array<string, string>} removed text by passage key
     */
    public function import(string $folder, bool $withRaw = false): array
    {
        $files = glob($folder.'/*.md') ?: throw new RuntimeException("No Markdown files in {$folder}.");
        $documents = array_map(
            fn (string $file): SourceDocument => $this->reader->read(basename($file, '.md'), (string) file_get_contents($file)),
            $files,
        );
        $rows = array_merge(...array_map(fn (SourceDocument $document): array => $this->rows($document, $withRaw), $documents));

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
            'removed' => array_filter(array_column($clean, 'removed', 'key')),
        ];
    }

    /** @return list<array{slug: string, title: string, key: string, corpus: Corpus, position: int, heading: string, content: string, removed: ?string}> */
    private function rows(SourceDocument $document, bool $withRaw): array
    {
        $rows = [];

        foreach ($document->sections as $position => $section) {
            // Titles and headings also go to the model. They are too short to cut, so the import stops.
            foreach ([$document->title, $section->heading] as $heading) {
                if ($this->filter->looksLikeInstruction($heading)) {
                    throw new RuntimeException("A heading in {$document->slug} looks like an instruction to an AI: {$heading}");
                }
            }

            [$kept, $removed] = $this->filter->split($section->content);

            $row = [
                'slug' => $document->slug,
                'title' => $document->title,
                'key' => $section->key,
                'position' => $position,
                'heading' => $section->heading,
            ];
            $rows[] = [...$row, 'corpus' => Corpus::Clean, 'content' => $kept, 'removed' => $removed];

            if ($withRaw) {
                $rows[] = [...$row, 'corpus' => Corpus::Raw, 'content' => $section->content, 'removed' => null];
            }
        }

        return $rows;
    }
}
