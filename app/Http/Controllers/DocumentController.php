<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Knowledge\Corpus;
use App\Models\Document;
use App\Models\Passage;
use Illuminate\Http\JsonResponse;

final class DocumentController
{
    public function index(): JsonResponse
    {
        return response()->json(['documents' => Document::query()->orderBy('title')->get(['slug', 'title'])]);
    }

    public function show(string $slug): JsonResponse
    {
        $document = Document::query()->where('slug', $slug)->firstOrFail();
        $passages = $document->passages()->where('corpus', Corpus::Clean)->orderBy('position')->get();

        return response()->json([
            'slug' => $document->slug,
            'title' => $document->title,
            'note' => $document->note,
            'sections' => $passages->map(fn (Passage $passage): array => [
                'passage' => $passage->key,
                'heading' => $passage->heading,
                'text' => $passage->content,
                'removed' => $passage->removed,
            ]),
        ]);
    }
}
