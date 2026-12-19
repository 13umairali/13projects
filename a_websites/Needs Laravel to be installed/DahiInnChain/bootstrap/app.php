<?php
// Dahiinn P1.S3 ID-0007 LOCKED R8

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', \App\Http\Middleware\EditionGuard::class);
        $middleware->alias([
            'dahiinn.active' => \App\Http\Middleware\EnsureActiveUser::class,
            'dahiinn.context' => \App\Http\Middleware\ResolveTenantContext::class,
            'dahiinn.platform' => \App\Http\Middleware\PlatformOwnerOnly::class,
            'dahiinn.idle' => \App\Http\Middleware\IdleTimeout::class,
            'dahiinn.password' => \App\Http\Middleware\EnforcePasswordChange::class,
            'dahiinn.can' => \App\Http\Middleware\RequirePermission::class,
            'dahiinn.locale' => \App\Http\Middleware\ApplyLocale::class,
            'dahiinn.module' => \App\Http\Middleware\EnsureModuleAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
