<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Ai\ModelUnavailable;
use App\Ai\RecordingMissing;
use App\Ai\SpendingLimitReached;
use App\Answering\Assistant;
use App\Answering\AssistantVersion;
use App\Answering\Outcome;
use App\Answering\Reply;
use App\Answering\Statement;
use App\Knowledge\PassageSearch;
use App\Knowledge\SearchHit;
use App\Knowledge\SearchMode;
use App\Models\Passage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final readonly class AskController
{
    public function __construct(
        private Assistant $assistant,
        private PassageSearch $search,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $question = $request->validate(['question' => ['required', 'string', 'min:3', 'max:500']])['question'];

        try {
            return response()->json($this->present($question, $this->assistant->answer($question, AssistantVersion::current())));
        } catch (RecordingMissing) {
            return response()->json($this->notRecorded($question));
        } catch (SpendingLimitReached $exception) {
            return response()->json(['message' => $exception->getMessage()], 402);
        } catch (ModelUnavailable $exception) {
            Log::error($exception->getMessage());

            return response()->json(['message' => 'The language model does not respond. Try again later.'], 503);
        }
    }

    /** @return array<string, mixed> */
    private function present(string $question, Reply $reply): array
    {
        return [
            'question' => $question,
            'outcome' => $reply->outcome->value,
            'statements' => array_map(fn (Statement $statement): array => [
                'text' => $statement->text,
                'citation' => [...$this->reference($statement->citation->passage), 'quote' => $statement->citation->quote],
            ], $reply->statements),
            'message' => match ($reply->outcome) {
                Outcome::Answer => null,
                Outcome::Clarify => 'Your question can mean several things. Which of these is closest?',
                Outcome::Refuse => 'I could not find a reliable answer in our documents, so I will not guess. I can pass your question to a person.',
            },
            'options' => array_map($this->reference(...), $reply->options),
            'handoff' => $reply->outcome === Outcome::Refuse,
            'recorded' => $reply->response->recorded ?? false,
            'model' => config('assistant.models.'.config('assistant.provider')),
            'duration_ms' => $reply->response?->durationMs,
        ];
    }

    /** @return array<string, mixed> */
    private function notRecorded(string $question): array
    {
        // Search by meaning also needs a model, so the demo can only look for the words.
        $hits = $this->search->search($question, SearchMode::Keyword, 3);

        return [
            'question' => $question,
            'outcome' => 'not_recorded',
            'statements' => [],
            'message' => 'This demo plays recorded answers and has none for this question. Start the live mode to ask anything.'
                .($hits === [] ? '' : ' These sections have some of your words:'),
            'options' => array_map(fn (SearchHit $hit): array => $this->reference($hit->passage), $hits),
            'handoff' => false,
            'recorded' => false,
            'model' => null,
            'duration_ms' => null,
        ];
    }

    /** @return array{passage: string, document: string, title: string, heading: string} */
    private function reference(Passage $passage): array
    {
        return [
            'passage' => $passage->key,
            'document' => $passage->document->slug,
            'title' => $passage->document->title,
            'heading' => $passage->heading,
        ];
    }
}
