<?php

declare(strict_types=1);

/**
 * Purpose: Primary Application Service Provider with Production Hardening Guards.
 * Domain Context: Configures strict Eloquent safety in non-production environments,
 *                 prohibits destructive database commands (`migrate:fresh`, `db:wipe`)
 *                 in production, and enforces HTTPS URL generation in production.
 * Key Dependencies: `Illuminate\Database\Eloquent\Model`, `Illuminate\Support\Facades\DB`, `Illuminate\Support\Facades\URL`.
 */

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services and enforce production runtime guardrails.
     */
    public function boot(): void
    {
        // Prevent accidental data loss commands (migrate:fresh, migrate:reset, db:wipe) in production
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Enforce strict Eloquent mode (prevent lazy loading & silently discarded attributes) outside production
        Model::shouldBeStrict(! $this->app->isProduction());

        // Force HTTPS scheme for all generated URLs and assets when running in production
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
