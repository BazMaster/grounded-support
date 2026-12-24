<?php

declare(strict_types=1);

use App\Ai\AnswerFormat;
use App\Answering\Citation;
use App\Answering\CitationCheck;
use App\Answering\CitationVerifier;
use App\Answering\Evidence;
use App\Answering\Statement;

const RETURNS = 'You can return unused pots within 30 days of delivery. Return shipping costs 3.50 euros.';

function verify(array $draft, AnswerFormat $format = AnswerFormat::Quote, CitationCheck $check = CitationCheck::Full): Statement|string
{
    return (new CitationVerifier)->verify($draft, new Evidence([passage(RETURNS)], $format), $check);
}

test('a statement with an exact quote passes', function (): void {
    $statement = verify(['source' => '1', 'text' => 'You have 30 days to return pots.', 'quote' => 'You can return unused pots within 30 days of delivery.']);

    expect($statement)->toBeInstanceOf(Statement::class)
        ->and($statement->citation->passage->key)->toBe('returns#return-window');
});

test('a bad statement fails', function (array $draft, string $reason): void {
    expect(verify($draft))->toBe($reason);
})->with([
    'invented quote' => [['source' => '1', 'text' => 'You have 60 days.', 'quote' => 'You can return pots within 60 days.'], 'the quote is not in the cited passage'],
    'changed number' => [['source' => '1', 'text' => 'You have 60 days to return pots.', 'quote' => 'within 30 days of delivery'], 'the quote does not have the number 60'],
    'unknown passage' => [['source' => '9', 'text' => 'You have 30 days.', 'quote' => 'within 30 days of delivery'], 'the cited source was not given to the model'],
    'other topic' => [['source' => '1', 'text' => 'Our founder loves mountain bicycles and jazz.', 'quote' => 'within 30 days of delivery'], 'the statement says something else than the quote'],
    'no quote' => [['source' => '1', 'text' => 'You have 30 days.'], 'the quote is not in the cited passage'],
    'number in words' => [['source' => '1', 'text' => 'You can return pots within ninety days.', 'quote' => 'within 30 days of delivery'], 'the quote does not have the number 90'],
    'one day' => [['source' => '1', 'text' => 'You can return pots within one day of delivery.', 'quote' => 'within 30 days of delivery'], 'the quote does not have the number 1'],
    'other unit' => [['source' => '1', 'text' => 'You can return pots within 30 years.', 'quote' => 'within 30 days of delivery'], 'the quote does not speak of year'],
    'money unit' => [['source' => '1', 'text' => 'You can return pots for 30 euros of delivery.', 'quote' => 'within 30 days of delivery'], 'the quote does not speak of euro'],
    'only yes' => [['source' => '1', 'text' => 'Yes.', 'quote' => 'within 30 days of delivery'], 'the statement has no content to check'],
    'wrong types' => [['source' => ['1'], 'text' => ['x']], 'the statement is empty'],
]);

test('with sentence numbers the code takes the quote from the passage', function (): void {
    $statement = verify(['source' => '1.2', 'text' => 'Return shipping costs 3.50 euros.'], AnswerFormat::SentenceNumber);

    expect($statement->citation->quote)->toBe('Return shipping costs 3.50 euros.');
});

test('with sentence numbers a number from another sentence fails', function (): void {
    expect(verify(['source' => '1.2', 'text' => 'You can return pots within 30 days.'], AnswerFormat::SentenceNumber))
        ->toBe('the quote does not have the number 30');
});

test('a citation cannot be created with text that is not in the passage', function (string $quote): void {
    new Citation(passage(RETURNS), $quote);
})->with(['Returns take 60 days.', '', '  '])->throws(InvalidArgumentException::class);
