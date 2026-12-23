<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Evaluation\Question;
use App\Evaluation\QuestionSet;
use App\Evaluation\ReportFile;
use Illuminate\Http\JsonResponse;

/** Read-only facts about the assistant: its mode, example questions and measured quality. */
final class InfoController
{
    public function status(): JsonResponse
    {
        $provider = config()->string('assistant.provider');

        return response()->json([
            'mode' => config('assistant.mode') === 'recorded' ? 'recorded' : 'live',
            'version' => config('assistant.version'),
            'provider' => $provider,
            'model' => config("assistant.models.{$provider}"),
            'paid' => $provider !== 'ollama',
        ]);
    }

    public function suggestions(QuestionSet $questions): JsonResponse
    {
        return response()->json(['suggestions' => array_map(
            fn (Question $question): array => ['question' => $question->question, 'type' => $question->type],
            $questions->all(),
        )]);
    }

    public function quality(ReportFile $reports): JsonResponse
    {
        $report = $reports->read(QuestionSet::TEST);

        return $report === null
            ? response()->json(['message' => 'There is no evaluation report yet.'], 404)
            : response()->json($report);
    }
}
