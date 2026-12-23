<?php

declare(strict_types=1);

namespace App\Ai;

/** Puts the spending limit in front of a paid model. */
final readonly class PaidTextModel implements TextModel
{
    /** Room for the JSON schema and the request format, which the provider also counts as input. */
    private const int EXTRA_INPUT_TOKENS = 2_000;

    public function __construct(
        private TextModel $model,
        private SpendingLimit $limit,
        private PriceList $prices,
        private bool $enabled,
    ) {}

    public function complete(ModelRequest $request): ModelResponse
    {
        if (! $this->enabled) {
            throw new ModelUnavailable('The paid provider is off. Set PAID_PROVIDER_ENABLED=true to allow paid requests.');
        }

        // A token is at least one byte, so the number of bytes is never too low.
        $mostInputTokens = strlen($request->instructions) + strlen($request->prompt) + self::EXTRA_INPUT_TOKENS;
        $worstCase = $this->prices->cost($request->model, $mostInputTokens, ModelRequest::MAX_OUTPUT_TOKENS);

        $booking = $this->limit->reserve($request->model, $worstCase);
        $response = $this->model->complete($request);
        $this->limit->settle($booking, $this->prices->cost($request->model, $response->inputTokens, $response->outputTokens));

        return $response;
    }
}
