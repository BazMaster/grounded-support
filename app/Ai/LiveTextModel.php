<?php

declare(strict_types=1);

namespace App\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Exceptions\AiException;

/** Asks a running model through the Laravel AI SDK. */
final class LiveTextModel implements TextModel
{
    public function complete(ModelRequest $request): ModelResponse
    {
        $start = hrtime(true);

        try {
            $response = (new SupportAgent($request))->prompt(
                $request->prompt,
                provider: $request->provider,
                model: $request->model,
            );
        } catch (ConnectionException|RequestException|AiException $exception) {
            throw new ModelUnavailable('The model did not answer: '.$exception->getMessage(), previous: $exception);
        }

        return new ModelResponse(
            data: $response->toArray(),
            inputTokens: $response->usage->inputTokens,
            outputTokens: $response->usage->outputTokens,
            durationMs: intdiv(hrtime(true) - $start, 1_000_000),
        );
    }
}
