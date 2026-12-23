<?php

declare(strict_types=1);

namespace App\Answering;

use App\Ai\ModelResponse;
use App\Ai\TextModel;
use App\Knowledge\PassageSearch;
use App\Knowledge\SearchHit;
use App\Models\Passage;

/** The whole path from a question to a reply. */
final readonly class Assistant
{
    private const int CLARIFY_OPTIONS = 3;

    public function __construct(
        private PassageSearch $search,
        private PromptBuilder $prompts,
        private TextModel $model,
        private CitationVerifier $verifier,
    ) {}

    public function answer(string $question, AssistantVersion $version): Reply
    {
        $hits = $this->search->search($question, $version->search, $version->passages, $version->corpus);

        if ($hits === []) {
            return Reply::refuse('search found nothing');
        }

        $evidence = new Evidence(array_map(fn (SearchHit $hit): Passage => $hit->passage, $hits), $version->format);
        $response = $this->model->complete($this->prompts->build($question, $evidence, $version));

        return match ($response->data['result'] ?? null) {
            'answer' => $this->checkedAnswer($response, $evidence, $question, $version->check),
            'unclear' => Reply::clarify(array_slice($evidence->passages, 0, self::CLARIFY_OPTIONS), $response),
            'no_answer' => Reply::refuse('the model found no answer in the passages', $response),
            default => Reply::refuse('the model returned an invalid response', $response),
        };
    }

    /** One bad statement is enough to refuse: a partial answer can hide an important condition. */
    private function checkedAnswer(ModelResponse $response, Evidence $evidence, string $question, CitationCheck $check): Reply
    {
        $drafts = $response->data['statements'] ?? [];
        $statements = [];

        foreach (is_array($drafts) ? $drafts : [] as $draft) {
            $result = $this->verifier->verify(is_array($draft) ? $draft : [], $evidence, $question, $check);

            if (is_string($result)) {
                return Reply::refuse('a citation failed: '.$result, $response);
            }

            $statements[] = $result;
        }

        return $statements === []
            ? Reply::refuse('the model gave no statement', $response)
            : Reply::answer($statements, $response);
    }
}
