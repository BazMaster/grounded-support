<?php

declare(strict_types=1);

use App\Ai\AnswerFormat;
use App\Ai\LiveTextModel;
use App\Ai\ModelRequest;
use App\Ai\ModelUnavailable;
use App\Ai\PaidTextModel;
use App\Ai\PriceList;
use App\Ai\SpendingLimit;
use App\Ai\SpendingLimitReached;
use App\Ai\TextModel;
use App\Models\PaidRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function paidRequest(): ModelRequest
{
    return new ModelRequest('anthropic', 'claude-haiku-5-5', 'Instructions', 'Prompt', AnswerFormat::SentenceNumber, ['1.1']);
}

function paidModel(int $limitMicrodollars): PaidTextModel
{
    return new PaidTextModel(new LiveTextModel, new SpendingLimit($limitMicrodollars), app(PriceList::class), enabled: true);
}

function fakeAnthropic(int $status = 200): void
{
    Http::preventStrayRequests();
    Http::fake(['api.anthropic.com/*' => Http::response($status === 200 ? [
        'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5', 'stop_reason' => 'end_turn',
        'content' => [['type' => 'text', 'text' => '{"result":"answer","statements":[{"source":"1.1","text":"Yes."}]}']],
        'usage' => ['input_tokens' => 1000, 'output_tokens' => 100],
    ] : ['type' => 'error', 'error' => ['type' => 'api_error', 'message' => 'broken']], $status)]);
}

test('a paid answer is read and its real cost is saved', function (): void {
    fakeAnthropic();

    $response = paidModel(1_000_000)->complete(paidRequest());

    expect($response->data['result'])->toBe('answer')
        ->and(PaidRequest::query()->sole())->cost_microdollars->toBe(150)->settled->toBeTrue();
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['thinking'] === ['type' => 'disabled'] && $request['max_tokens'] === 500);
});

test('no request is sent when the worst case would pass the limit', function (): void {
    fakeAnthropic();

    expect(fn () => paidModel(100)->complete(paidRequest()))->toThrow(SpendingLimitReached::class);
    Http::assertNothingSent();
});

test('the limit counts earlier requests of this month only', function (): void {
    $limit = new SpendingLimit(1000);
    $this->travelTo('2026-11-30 23:00:00');
    $limit->reserve('m', 1000);
    expect(fn () => $limit->reserve('m', 1))->toThrow(SpendingLimitReached::class);

    $this->travelTo('2026-12-01 00:00:01');
    $limit->reserve('m', 600);
    expect($limit->spent())->toBe(600)
        ->and(fn () => $limit->reserve('m', 401))->toThrow(SpendingLimitReached::class);
});

test('a failed request keeps the worst case booked', function (): void {
    fakeAnthropic(500);

    expect(fn () => paidModel(1_000_000)->complete(paidRequest()))->toThrow(ModelUnavailable::class)
        ->and(PaidRequest::query()->sole())->settled->toBeFalse()->cost_microdollars->toBeGreaterThan(0);
});

test('a paid provider is off unless it is allowed', function (): void {
    fakeAnthropic();
    config(['assistant.mode' => 'live', 'assistant.provider' => 'anthropic']);

    expect(fn () => app(TextModel::class)->complete(paidRequest()))->toThrow(ModelUnavailable::class, 'The paid provider is off');
    Http::assertNothingSent();

    app()->forgetInstance(TextModel::class);
    config(['assistant.paid.enabled' => true]);
    expect(app(TextModel::class)->complete(paidRequest())->data['result'])->toBe('answer');
});
