<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Evaluation\Question;
use App\Evaluation\QuestionSet;
use App\Evaluation\ReportFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    /** The final comparison, or with ?split=test the history of all versions. */
    public function quality(Request $request, ReportFile $reports): JsonResponse
    {
        $report = $reports->read($request->query('split') === QuestionSet::TEST ? QuestionSet::TEST : QuestionSet::HOLDOUT);

        return $report === null
            ? response()->json(['message' => 'There is no evaluation report yet.'], 404)
            : response()->json($report);
    }
}
