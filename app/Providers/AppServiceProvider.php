<?php

namespace App\Providers;

use App\Support\AuditHistory;
use Illuminate\Support\Facades\Gate;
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
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The «السجل» tab and the audit log are for SA and AD only (CMP-15, BRD 5 note 3).
        Gate::define(AuditHistory::GATE, fn ($user) => AuditHistory::allows($user));
    }
}
