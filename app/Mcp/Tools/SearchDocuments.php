<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Ai\ModelUnavailable;
use App\Ai\RecordingMissing;
use App\Knowledge\PassageSearch;
use App\Knowledge\SearchHit;
use App\Knowledge\SearchMode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Search the help documents by words and meaning. Returns passages with keys to cite.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class SearchDocuments extends Tool
{
    public function __construct(private readonly PassageSearch $search) {}

    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:500'],
            'limit' => ['integer', 'min:1', 'max:10'],
        ]);
        $limit = (int) ($input['limit'] ?? 5);
        $mode = SearchMode::Hybrid;

        try {
            $hits = $this->search->search($input['query'], $mode, $limit);
        } catch (RecordingMissing|ModelUnavailable) {
            // Without a running embedding model only the search by words works. The result says so.
            $mode = SearchMode::Keyword;
            $hits = $this->search->search($input['query'], $mode, $limit);
        }

        return Response::structured([
            'search' => $mode->value,
            'passages' => array_map(fn (SearchHit $hit): array => [
                'passage' => $hit->passage->key,
                'title' => $hit->passage->document->title,
                'heading' => $hit->passage->heading,
                'text' => $hit->passage->content,
            ], $hits),
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('A question or some words')->required(),
            'limit' => $schema->integer()->description('Number of passages, 1 to 10')->min(1)->max(10)->default(5),
        ];
    }
}
