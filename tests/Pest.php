<?php

declare(strict_types=1);

use App\Ai\Embedder;
use App\Ai\ModelResponse;
use App\Ai\TextModel;
use App\Knowledge\KnowledgeImporter;
use App\Models\Document;
use App\Models\Passage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\ScriptedTextModel;
use Tests\Fakes\WordEmbedder;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Unit');
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/** Fills the search index with small documents, given as slug => Markdown body. */
function importDocuments(array $bodies): void
{
    app()->instance(Embedder::class, new WordEmbedder);
    $folder = sys_get_temp_dir().'/knowledge-'.bin2hex(random_bytes(6));
    mkdir($folder);

    foreach ($bodies as $slug => $body) {
        file_put_contents("{$folder}/{$slug}.md", "---\ntitle: ".ucfirst($slug)."\n---\n{$body}\n");
    }

    try {
        app(KnowledgeImporter::class)->import($folder, withRaw: true);
    } finally {
        array_map(unlink(...), glob($folder.'/*'));
        rmdir($folder);
    }
}

/** Replaces the language model with one that always returns this JSON. */
function modelReturns(array $data): ScriptedTextModel
{
    $model = new ScriptedTextModel(new ModelResponse($data, 100, 20, 1500));
    app()->instance(TextModel::class, $model);

    return $model;
}

function passage(string $content, string $heading = 'Return window', string $title = 'Returns'): Passage
{
    $passage = new Passage(['key' => 'returns#return-window', 'heading' => $heading, 'content' => $content]);

    return $passage->setRelation('document', new Document(['slug' => 'returns', 'title' => $title]));
}
