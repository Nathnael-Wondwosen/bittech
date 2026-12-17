<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\SchedulerHeartbeat;
use Filament\Widgets\Widget;

/**
 * "Ready to launch?" card for administrators: checks the things that make the site look unfinished
 * or stop it working (placeholder contacts, no e-mail, cars without photos...). Hidden when all done.
 */
class LaunchChecklist extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.launch-checklist';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin() && collect(static::checks())->contains('done', false);
    }

    /** @return list<array{label: string, hint: string, done: bool, url: ?string, important: bool}> */
    public static function checks(): array
    {
        $withoutPhotos = Vehicle::published()->whereDoesntHave('media')->count();
        $servicesWithoutCover = Service::active()->whereDoesntHave('media')->count();
        $mailer = config('mail.default');
        $settings = ManageSettings::getUrl();

        return [
            [
                'label' => 'Real phone number',
                'hint' => 'The website still shows the placeholder +251 900 000 000.',
                'done' => ! str_contains((string) setting('phone'), '900 000 000'),
                'url' => $settings,
                'important' => true,
            ],
            [
                'label' => 'Real e-mail address',
                'hint' => 'Booking alerts go to the address in Website settings.',
                'done' => ! str_ends_with((string) setting('email'), '@example.com'),
                'url' => $settings,
                'important' => true,
            ],
            [
                'label' => 'E-mail sending set up',
                'hint' => 'Mail is only written to the log. Your developer adds the SMTP details to .env.',
                'done' => ! in_array($mailer, ['log', 'array'], true),
                'url' => null,
                'important' => true,
            ],
            [
                'label' => 'Scheduled jobs running',
                'hint' => ($last = SchedulerHeartbeat::lastRun())
                    ? 'Last run '.$last->diffForHumans().'. Unconfirmed requests and no-shows are not being released. Check the server cron job.'
                    : 'Unconfirmed requests and no-shows are not released automatically. Your developer adds the cron job (see DEPLOYMENT.md).',
                'done' => SchedulerHeartbeat::isHealthy(),
                'url' => null,
                'important' => true,
            ],
            [
                'label' => 'Vehicle photos',
                'hint' => $withoutPhotos ? "{$withoutPhotos} published vehicle(s) have no photo yet." : 'Every vehicle has a photo.',
                'done' => $withoutPhotos === 0,
                'url' => VehicleResource::getUrl('index'),
                'important' => false,
            ],
            [
                'label' => 'Service cover photos',
                'hint' => $servicesWithoutCover ? "{$servicesWithoutCover} service(s) have no cover photo." : 'All services have a cover photo.',
                'done' => $servicesWithoutCover === 0,
                'url' => ServiceResource::getUrl('index'),
                'important' => false,
            ],
            [
                'label' => 'Home page banner image',
                'hint' => 'Upload a cut-out PNG of your cars in Website settings, Home page tab.',
                'done' => setting_image('hero_image') !== null,
                'url' => $settings,
                'important' => false,
            ],
            [
                'label' => 'SMS provider connected',
                'hint' => 'Customer text messages are only logged until an SMS provider is connected.',
                'done' => ! in_array(config('services.sms.driver'), ['log', 'null', null, ''], true),
                'url' => null,
                'important' => false,
            ],
            [
                'label' => 'Two-step login for admins',
                'hint' => 'Turn it on under your Profile (top-right menu).',
                'done' => ! User::query()->where('role', 'admin')->where('is_active', true)->whereNull('app_authentication_secret')->exists(),
                'url' => UserResource::getUrl('index'),
                'important' => false,
            ],
        ];
    }

    protected function getViewData(): array
    {
        $checks = static::checks();

        return [
            'checks' => $checks,
            'done' => collect($checks)->where('done', true)->count(),
            'total' => count($checks),
        ];
    }
}
