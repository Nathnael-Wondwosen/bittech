<?php

namespace App\Providers;

use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Support\CompressResponse;
use App\Support\SiteCache;
use App\Support\Sms\LogSmsGateway;
use App\Support\Sms\NullSmsGateway;
use App\Support\Sms\SmsGateway;
use InvalidArgumentException;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsGateway::class, fn () => match (config('services.sms.driver')) {
            'null', null, '' => new NullSmsGateway,
            'log' => new LogSmsGateway,
            // 'provider' => new ProviderSmsGateway(config('services.sms.token'), config('services.sms.sender')),
            default => throw new InvalidArgumentException('Unknown SMS_DRIVER: '.config('services.sms.driver')),
        });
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

        // Behind a load balancer / Cloudflare: HTTPS detection, client IPs and rate limits.
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Any content change clears the public page caches.
        foreach ([Vehicle::class, VehicleCategory::class, Service::class, Media::class] as $model) {
            $model::saved(fn () => SiteCache::flush());
            $model::deleted(fn () => SiteCache::flush());
        }

        // After every package has started, so it runs after Livewire has added its scripts to the page.
        $this->app->booted(fn () => Event::listen(RequestHandled::class, CompressResponse::class.'@__invoke'));

        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                \App\Models\Activity::record('login', $event->user, userId: $event->user->getKey());
            }
        });
    }
}
