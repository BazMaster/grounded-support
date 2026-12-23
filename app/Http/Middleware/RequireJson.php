<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Another web page can send a plain form to this app without asking the browser for permission,
 * but it cannot send JSON. So accepting only JSON keeps other pages from asking (paid) questions.
 */
final class RequireJson
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->isMethod('POST') && ! $request->isJson(), 415, 'Send JSON.');

        return $next($request);
    }
}
