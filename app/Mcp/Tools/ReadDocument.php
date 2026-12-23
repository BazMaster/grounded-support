<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Knowledge\Corpus;
use App\Models\Document;
use App\Models\Passage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Read one help document by its slug.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ReadDocument extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $slug = $request->validate(['slug' => ['required', 'string', 'max:100']])['slug'];
        $document = Document::query()->where('slug', $slug)->first();

        if ($document === null) {
            return Response::error('There is no document with this slug. Use the list tool to see all slugs.');
        }

        $sections = $document->passages()->where('corpus', Corpus::Clean)->orderBy('position')->get()
            ->map(fn (Passage $passage): array => [
                'passage' => $passage->key,
                'heading' => $passage->heading,
                'text' => $passage->content,
                'some_text_was_removed' => $passage->removed !== null,
            ])->all();

        return Response::structured(['slug' => $document->slug, 'title' => $document->title, 'sections' => $sections]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['slug' => $schema->string()->description('For example "returns"')->required()];
    }
}
