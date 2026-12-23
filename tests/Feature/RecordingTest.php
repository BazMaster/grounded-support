<?php

declare(strict_types=1);

use App\Ai\AnswerFormat;
use App\Ai\EmbeddingSource;
use App\Ai\ModelRequest;
use App\Ai\ModelResponse;
use App\Ai\RecordedEmbeddingSource;
use App\Ai\RecordedTextModel;
use App\Ai\RecordingFile;
use App\Ai\RecordingMissing;
use Tests\Fakes\ScriptedTextModel;

beforeEach(function (): void {
    $this->path = tempnam(sys_get_temp_dir(), 'recording');
});

afterEach(fn () => unlink($this->path));

function recordedRequest(string $prompt = 'Prompt', string $instructions = 'Rules', string $model = 'm', array $sources = ['1']): ModelRequest
{
    return new ModelRequest('ollama', $model, $instructions, $prompt, AnswerFormat::Quote, $sources);
}

test('a response is recorded once and played back without the model', function (): void {
    $live = new ScriptedTextModel(new ModelResponse(['result' => 'no_answer'], 10, 5, 900));
    $recorder = new RecordedTextModel(new RecordingFile($this->path), $live);
    $recorder->complete(recordedRequest());
    $recorder->complete(recordedRequest());

    $played = (new RecordedTextModel(new RecordingFile($this->path)))->complete(recordedRequest());

    expect($live->requests)->toHaveCount(1)
        ->and($played->data)->toBe(['result' => 'no_answer'])
        ->and($played->durationMs)->toBe(900)
        ->and($played->recorded)->toBeTrue();
});

test('any change of the request needs a new recording', function (ModelRequest $changed): void {
    $live = new ScriptedTextModel(new ModelResponse([], 1, 1, 1));
    (new RecordedTextModel(new RecordingFile($this->path), $live))->complete(recordedRequest());

    (new RecordedTextModel(new RecordingFile($this->path)))->complete($changed);
})->with([
    'prompt' => fn () => recordedRequest(prompt: 'Other'),
    'instructions' => fn () => recordedRequest(instructions: 'Other'),
    'model' => fn () => recordedRequest(model: 'other'),
    'sources' => fn () => recordedRequest(sources: ['1', '2']),
])->throws(RecordingMissing::class);

test('vectors keep their order and are recorded by text', function (): void {
    $live = new class implements EmbeddingSource
    {
        public int $texts = 0;

        public function embed(array $texts): array
        {
            $this->texts += count($texts);

            return array_map(fn (string $text): array => [(float) strlen($text), 0.5], $texts);
        }
    };
    $source = new RecordedEmbeddingSource(new RecordingFile($this->path), 'm', $live);
    $source->embed(['aa']);

    expect($source->embed(['aaaa', 'aa', 'aaaa']))->toBe([[4.0, 0.5], [2.0, 0.5], [4.0, 0.5]])
        ->and($live->texts)->toBe(2)
        ->and(fn () => (new RecordedEmbeddingSource(new RecordingFile($this->path), 'other-model'))->embed(['aa']))->toThrow(RecordingMissing::class);
});
