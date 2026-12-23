<?php

declare(strict_types=1);

use App\Mcp\DocumentServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', DocumentServer::class)->middleware('throttle:mcp');
Mcp::local('documents', DocumentServer::class);
