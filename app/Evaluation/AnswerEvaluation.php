<?php

declare(strict_types=1);

namespace App\Evaluation;

use App\Ai\ModelResponse;
use App\Ai\PriceList;
use App\Answering\Assistant;
use App\Answering\AssistantVersion;
use Closure;

/** Runs one version of the assistant on a list of questions. */
final readonly class AnswerEvaluation
{
    /** The paid model used to say what the same number of tokens would cost. */
    private const string PRICE_EXAMPLE = 'claude-haiku-5-5';

    public function __construct(
        private Assistant $assistant,
        private AnswerScorer $scorer,
        private Metrics $metrics,
        private PriceList $prices,
    ) {}

    /**
     * @param  list<Question>  $questions
     * @param  ?Closure(Result): void  $progress
     * @return list<Result>
     */
    public function run(AssistantVersion $version, array $questions, ?Closure $progress = null): array
    {
        return array_map(function (Question $question) use ($version, $progress): Result {
            $result = $this->scorer->score($question, $this->assistant->answer($question->question, $version));
            $progress instanceof Closure && $progress($result);

            return $result;
        }, $questions);
    }

    /**
     * @param  list<Result>  $results
     * @return array<string, mixed> one entry of "versions" in the report
     */
    public function summary(AssistantVersion $version, array $results): array
    {
        $responses = array_values(array_filter(array_map(fn (Result $result): ?ModelResponse => $result->reply->response, $results)));
        $times = array_map(fn (ModelResponse $response): int => $response->durationMs, $responses);
        sort($times);
        $input = array_sum(array_map(fn (ModelResponse $response): int => $response->inputTokens, $responses));
        $output = array_sum(array_map(fn (ModelResponse $response): int => $response->outputTokens, $responses));

        $perRequest = array_map(fn (ModelResponse $response): int => $this->prices->cost(self::PRICE_EXAMPLE, $response->inputTokens, $response->outputTokens), $responses);

        $price = round(array_sum($perRequest) / 1_000_000, 4);

        return [
            'version' => $version->name,
            'change' => $version->change,
            'current' => $version->name === config('assistant.version'),
            'metrics' => $this->metrics->calculate($results),
            'median_ms' => $this->percentile($times, 0.5),
            'p95_ms' => $this->percentile($times, 0.95),
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cost_usd' => config('assistant.provider') === 'ollama' ? 0.0 : $price,
            'paid_equivalent_usd' => $price,
        ];
    }

    /** @param list<int> $sorted */
    private function percentile(array $sorted, float $part): ?int
    {
        return $sorted === [] ? null : $sorted[(int) ceil($part * count($sorted)) - 1];
    }
}
