<?php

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
        $middleware->alias([
            'voice.signature' => \App\Http\Middleware\VerifyVoiceRuntimeSignature::class,
        ]);
        // Behind Coolify / Traefik reverse proxy
        $middleware->trustProxies(at: '*');
        // Browser console calls /api/v1 with the signed-in session (CSRF protected)
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Carrier webhooks cannot send CSRF tokens
        $middleware->validateCsrfTokens(except: ['api/v1/telephony/*', 'api/v1/voice-runtime/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
