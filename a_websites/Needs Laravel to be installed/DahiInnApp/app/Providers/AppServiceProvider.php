<?php
// Dahiinn P1.S1 ID-0007 LOCKED R1

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One request-scoped tenant context, shared by scopes, middleware, services and views.
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        //
    }
}
