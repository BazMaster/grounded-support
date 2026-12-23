<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Handoff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class HandoffController
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $handoff = Handoff::query()->create([
            'reference' => 'QM-'.Str::upper(Str::random(8)),
            'question' => $data['question'],
            'note' => $data['note'] ?? null,
        ]);

        return response()->json(['reference' => $handoff->reference], 201);
    }
}
