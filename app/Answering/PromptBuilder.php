<?php

declare(strict_types=1);

namespace App\Answering;

use App\Ai\AnswerFormat;
use App\Ai\ModelRequest;

final class PromptBuilder
{
    public function build(string $question, Evidence $evidence, AssistantVersion $version): ModelRequest
    {
        $provider = config()->string('assistant.provider');

        return new ModelRequest(
            provider: $provider,
            model: config()->string("assistant.models.{$provider}"),
            instructions: $this->instructions($version),
            prompt: $this->prompt($question, $evidence),
            format: $evidence->format,
            sources: $evidence->labels(),
        );
    }

    private function instructions(AssistantVersion $version): string
    {
        $citing = match ($version->format) {
            AnswerFormat::Quote => 'For each statement give the number of the passage in "source" and copy the exact sentence that proves it in "quote".',
            AnswerFormat::SentenceNumber, AnswerFormat::FindingFirst, AnswerFormat::NoIsAnAnswer => 'For each statement give in "source" the number of the sentence that proves it, for example "2.1".',
        };

        return str_replace('{citing}', $citing, config()->string("assistant.prompts.{$version->prompt}"));
    }

    private function prompt(string $question, Evidence $evidence): string
    {
        // Angle brackets are removed, so neither a document nor a question can close its block.
        $passages = strtr($evidence->toPrompt(), ['<' => '(', '>' => ')']);
        $question = strtr($question, ['<' => '(', '>' => ')']);

        return "<passages>\n{$passages}\n</passages>\n\n<question>\n{$question}\n</question>";
    }
}
