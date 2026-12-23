<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Document;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('List all help documents with their slugs and titles.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListDocuments extends Tool
{
    public function handle(): ResponseFactory
    {
        return Response::structured(['documents' => Document::query()->orderBy('slug')->get(['slug', 'title'])->toArray()]);
    }
}
