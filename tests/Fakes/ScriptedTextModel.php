<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Ai\ModelRequest;
use App\Ai\ModelResponse;
use App\Ai\TextModel;

final class ScriptedTextModel implements TextModel
{
    /** @var list<ModelRequest> */
    public array $requests = [];

    public function __construct(private readonly ModelResponse $response) {}

    public function complete(ModelRequest $request): ModelResponse
    {
        $this->requests[] = $request;

        return $this->response;
    }
}
