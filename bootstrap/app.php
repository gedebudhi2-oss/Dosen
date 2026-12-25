<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'tenant' => \App\Http\Middleware\ResolveTenant::class,
            'tenant.same' => \App\Http\Middleware\EnsureSameTenant::class,
            'tenant.audit' => \App\Http\Middleware\AuditTenantAction::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Endpoint scan dipakai via fetch/AJAX; paksa respons JSON agar error
        // (419 sesi habis, 401, validasi, dll) bisa dibaca frontend dengan jelas.
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e) {
            if ($request->is('absensi/scan')) {
                return true;
            }
            return $request->expectsJson();
        });
    })->create();
