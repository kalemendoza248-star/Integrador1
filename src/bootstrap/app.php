<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Confía en el proxy que está delante de nginx (Cloudflare Tunnel o la red de Docker).
        // Se usan rangos privados en vez de una IP fija porque la subred de Docker cambia entre equipos.
        $middleware->trustProxies(
            at: ['127.0.0.1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->web(append: [
            \App\Http\Middleware\ForcePasswordChange::class,
        ]);
        $middleware->api(prepend: [
            \Illuminate\Session\Middleware\StartSession::class,
        ]);
        $middleware->alias([
            'api.local' => \App\Http\Middleware\ApiTokenLocal::class,
            'form.access' => \App\Http\Middleware\AutorizaFormulario::class,
        ]);
        $middleware->redirectUsersTo(function (Request $request) {
            $ruta = \App\Support\InicioPorRol::ruta($request->user()?->trabajador);

            return $ruta ? route($ruta) : route('logout.forzado');
        });
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
        // La API siempre responde errores en JSON (sin esto, un 422 del POS era un redirect 302).
        $exceptions->shouldRenderJsonWhen(fn(Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();
