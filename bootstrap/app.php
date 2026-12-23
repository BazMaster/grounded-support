<?php

declare(strict_types=1);

use App\Http\Middleware\RequireJson;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        health: '/up',
        // No sessions or cookies are needed, so the "web" middleware group is not used.
        then: fn () => require __DIR__.'/../routes/web.php',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [RequireJson::class]);

        // There is no login. Without this check a web page could reach the local app through its own domain name.
        $middleware->trustHosts(at: fn (): array => config()->array('assistant.allowed_hosts'), subdomains: false);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());
    })->create();
