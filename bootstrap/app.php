<?php

use App\Http\Middleware\EnsureAlgunaCapacidad;
use App\Http\Middleware\EnsureCapacidad;
use App\Http\Middleware\EnsureModulo;
use App\Http\Middleware\EnsureProjectRole;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));

        $middleware->alias([
            'role' => EnsureRole::class,
            'role.proyecto' => EnsureProjectRole::class,
            'puede' => EnsureCapacidad::class,
            'puede_alguna' => EnsureAlgunaCapacidad::class,
            'modulo' => EnsureModulo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
