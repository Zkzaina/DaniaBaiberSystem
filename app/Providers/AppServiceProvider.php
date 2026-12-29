<?php

namespace App\Providers;

use App\Contracts\DatabaseDump;
use App\Contracts\WebPush;
use App\Contracts\WhatsApp;
use App\Enums\Role;
use App\Events\WhatsAppConnected;
use App\Jobs\SyncMetaTemplates;
use App\Messaging\BrowserWebPush;
use App\Messaging\LogWebPush;
use App\Messaging\LogWhatsApp;
use App\Messaging\MetaTemplates;
use App\Messaging\MetaWhatsApp;
use App\Models\User;
use App\Support\AuditHistory;
use App\Support\Backups\MysqlDump;
use App\Support\MessageTemplates;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(WhatsApp::class, fn () => match (config('services.whatsapp.driver')) {
            'meta' => new MetaWhatsApp,
            default => new LogWhatsApp,
        });
        $this->app->bind(WebPush::class, fn () => match (config('services.push.driver')) {
            'browser' => new BrowserWebPush,
            default => new LogWebPush,
        });
        $this->app->bind(DatabaseDump::class, MysqlDump::class);   // SET-11 backups (US-013)
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // «اختبار الاتصال» (SET-11) brings the templates' approval statuses (SET-05, US-012).
        Event::listen(WhatsAppConnected::class, [MessageTemplates::class, 'applyStatuses']);
        // US-090: Meta then gets the texts it does not have yet
        Event::listen(WhatsAppConnected::class, fn () => MetaTemplates::on() ? SyncMetaTemplates::dispatch(true) : null);

        // The «السجل» tab and the audit log are for SA and AD only (CMP-15, BRD 5 note 3).
        Gate::define(AuditHistory::GATE, fn ($user) => AuditHistory::allows($user));

        // SET-01 and SET-02: staff accounts are managed by SA and AD (BR-001, BR-002).
        Gate::define('manage-users', fn (User $user) => $user->hasRole(Role::SA, Role::AD));
        // SET-04 · القوائم المرجعية (US-009): SA and AD only (BR-001)
        Gate::define('manage-lists', fn (User $user) => $user->hasRole(Role::SA, Role::AD));
        // SET-03 · الفروع (US-008): SA and AD only (BR-001)
        Gate::define('manage-branches', fn (User $user) => $user->hasRole(Role::SA, Role::AD));
    }
}
