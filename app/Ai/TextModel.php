<?php

declare(strict_types=1);

namespace App\Ai;

/** A language model that returns JSON. */
interface TextModel
{
    /**
     * @throws ModelUnavailable
     * @throws SpendingLimitReached
     * @throws RecordingMissing
     */
    public function complete(ModelRequest $request): ModelResponse;
}
