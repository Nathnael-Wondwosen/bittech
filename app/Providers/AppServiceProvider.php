<?php

namespace App\Providers;

use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Support\SiteCache;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Development: fail loudly on N+1 queries, silently-dropped attributes and typos.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Production: refuse destructive artisan commands (migrate:fresh, db:wipe...) and force HTTPS links.
        DB::prohibitDestructiveCommands($this->app->isProduction());
        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        // Any content change clears the public page caches.
        foreach ([Vehicle::class, VehicleCategory::class, Service::class, Media::class] as $model) {
            $model::saved(fn () => SiteCache::flush());
            $model::deleted(fn () => SiteCache::flush());
        }

        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }
}
