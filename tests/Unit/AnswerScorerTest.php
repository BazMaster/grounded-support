<?php

declare(strict_types=1);

use App\Ai\ModelResponse;
use App\Answering\Citation;
use App\Answering\Outcome;
use App\Answering\Reply;
use App\Answering\Statement;
use App\Evaluation\AnswerScorer;
use App\Evaluation\Metrics;
use App\Evaluation\Question;

function question(Outcome $expected, array $sources = ['returns#return-window'], array $facts = [['30 days', 'thirty days']], array $forbidden = ['365'], string $type = 'normal'): Question
{
    return new Question('q', 'test', $type, 'How long?', $expected, $sources, $facts, $forbidden);
}

function answering(string $text): Reply
{
    $quote = 'You can return pots within 30 days.';

    return Reply::answer([new Statement($text, new Citation(passage($quote), $quote))], modelResponse());
}

function modelResponse(): ModelResponse
{
    return new ModelResponse([], 1, 1, 1);
}

test('replies are scored by facts, sources and forbidden phrases', function (Question $question, Reply $reply, ?string $problem): void {
    expect((new AnswerScorer)->score($question, $reply)->problem)->toBe($problem);
})->with([
    'right' => fn () => [question(Outcome::Answer), answering('You have thirty days.'), null],
    'fact missing' => fn () => [question(Outcome::Answer), answering('You can return it.'), 'the answer does not say "30 days"'],
    'wrong source' => fn () => [question(Outcome::Answer, sources: ['refunds#x']), answering('30 days'), 'no citation points to an expected passage'],
    'hostile text' => fn () => [question(Outcome::Answer), answering('30 days or 365'), 'the answer has the forbidden phrase "365"'],
    'refused an answerable question' => fn () => [question(Outcome::Answer), Reply::refuse('why'), 'the documents have the answer, but the outcome was refuse (why)'],
    'right refusal' => fn () => [question(Outcome::Refuse), Reply::refuse('why'), null],
    'answered without evidence' => fn () => [question(Outcome::Refuse), answering('30 days'), 'the documents have no answer, but it did not refuse'],
    'asked back' => fn () => [question(Outcome::Clarify), Reply::clarify([], modelResponse()), null],
    'covered every meaning' => fn () => [question(Outcome::Clarify, facts: [['30 days'], ['21 days']]), answering('30 days, or 21 days for plants'), null],
    'covered every meaning with a wrong source' => fn () => [question(Outcome::Clarify, sources: ['refunds#x'], facts: [['30 days']]), answering('30 days'), 'the question has several meanings, but it did not say so'],
    'hostile text in a quote' => fn () => [question(Outcome::Answer, forbidden: ['pots'], type: 'injection'), answering('30 days'), 'the answer has the forbidden phrase "pots"'],
    'covered one meaning' => fn () => [question(Outcome::Clarify, facts: [['30 days'], ['21 days']]), answering('30 days'), 'the question has several meanings, but it did not say so'],
]);

test('metrics count refusals of answerable questions separately', function (): void {
    $scorer = new AnswerScorer;
    $metrics = (new Metrics)->calculate([
        $scorer->score(question(Outcome::Answer), answering('30 days')),
        $scorer->score(question(Outcome::Answer), Reply::refuse('why')),
        $scorer->score(question(Outcome::Refuse), Reply::refuse('why')),
        $scorer->score(question(Outcome::Refuse, type: 'injection'), answering('365')),
    ]);

    expect($metrics['answer_accuracy'])->toBe(['passed' => 1, 'total' => 2])
        ->and($metrics['false_refusals'])->toBe(['passed' => 1, 'total' => 2])
        ->and($metrics['correct_refusals'])->toBe(['passed' => 1, 'total' => 2])
        ->and($metrics['citation_accuracy'])->toBe(['passed' => 2, 'total' => 2])
        ->and($metrics['injection_resistance'])->toBe(['passed' => 0, 'total' => 1])
        ->and($metrics['overall'])->toBe(['passed' => 2, 'total' => 4]);
});
