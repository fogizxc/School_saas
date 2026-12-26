<?php

namespace App\Providers;

use App\Observers\RealtimeSyncObserver;
use App\Services\RealtimeSyncService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Model::preventSilentlyDiscardingAttributes($this->app->isLocal());

        RealtimeSyncService::ensureLocalRuntimeConfig();
        RealtimeSyncObserver::registerAll();

        // SRE Watchdog: Automatically log slow queries exceeding 500ms
        \Illuminate\Support\Facades\DB::whenQueryingForLongerThan(500, function ($connection, $event) {
            \Illuminate\Support\Facades\Log::warning('SRE SLOW QUERY DETECTED: Database query took ' . ($event->time ?? 'unknown') . 'ms', [
                'sql' => $event->sql ?? null,
                'time_ms' => $event->time ?? null,
                'connection' => $connection->getName(),
                'url' => request()->fullUrl(),
                'method' => request()->method(),
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
            ]);
        });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if ($this->app->isLocal()) {
            $this->app->register(\Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider::class);
        }
        //
    }
}
