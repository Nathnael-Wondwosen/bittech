<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Models\Vehicle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

/**
 * Gives vehicles and services a starting photo from the bundled library in public/images,
 * so the site never shows empty cards. Only fills records that have no photo yet:
 * anything uploaded in the admin is never replaced. Safe to run any number of times.
 *
 *   php artisan site:stock-photos
 */
class AttachStockPhotos extends Command
{
    protected $signature = 'site:stock-photos {--dry-run : Only list what would be attached}';

    protected $description = 'Attach the bundled photos to vehicles and services that have none';

    public function handle(): int
    {
        $attached = 0;

        // Vehicles: "hilux.jpg" and "hilux-2.jpg" both go to the "Hilux Double Cab".
        $fleet = $this->library('fleet');
        foreach (Vehicle::query()->get() as $vehicle) {
            if ($vehicle->hasMedia(Vehicle::MEDIA_GALLERY)) {
                continue;
            }
            $model = implode('', self::words($vehicle->model));
            $files = array_column(array_filter($fleet, fn ($f) => str_contains($model, implode('', $f['words']))), 'path');
            $attached += $this->attach($vehicle, $files, Vehicle::MEDIA_GALLERY, $vehicle->full_name);
        }

        // Services: every word of the file name appears in the title ("car-rent-sales" → "Car Rent & Vehicle Sales").
        $covers = $this->library('services');
        foreach (Service::query()->get() as $service) {
            if ($service->hasMedia(Service::MEDIA_COVER)) {
                continue;
            }
            $title = self::words($service->title);
            $match = collect($covers)->first(fn ($f) => array_diff($f['words'], $title) === []);
            $attached += $this->attach($service, $match ? [$match['path']] : [], Service::MEDIA_COVER, $service->title);
        }

        $this->info($this->option('dry-run') ? "{$attached} photo(s) would be attached." : "{$attached} photo(s) attached.");

        return self::SUCCESS;
    }

    /** @return list<array{words: list<string>, path: string}> photos in public/images/{folder}, main photo before "-2" */
    private function library(string $folder): array
    {
        $dir = public_path('images/'.$folder);
        if (! File::isDirectory($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
            ->sortBy(fn ($f) => $f->getFilenameWithoutExtension())
            ->map(fn ($f) => [
                'words' => self::words(preg_replace('/-\d+$/', '', $f->getFilenameWithoutExtension())),
                'path' => $f->getPathname(),
            ])
            ->values()
            ->all();
    }

    /** "Land Cruiser Prado" → [land, cruiser, prado]; "D-Max" → [dmax]; "car-rent-sales" → [car, rent, sales]. */
    private static function words(string $value): array
    {
        $value = Str::lower(Str::ascii($value));
        $value = preg_replace('/(?<=\b[a-z])-(?=[a-z])/', '', $value); // D-Max → dmax

        return array_values(array_filter(preg_split('/[^a-z0-9]+/', $value)));
    }

    /** @param list<string> $files */
    private function attach(Vehicle|Service $model, array $files, string $collection, string $label): int
    {
        $count = 0;
        foreach ($files as $path) {
            $this->line("  {$label}  <-  ".basename($path));
            if ($this->option('dry-run')) {
                $count++;

                continue;
            }
            try {
                $model->addMedia($path)
                    ->preservingOriginal()
                    ->usingName($label)
                    ->toMediaCollection($collection);
                $count++;
            } catch (Throwable $e) {
                $this->warn('  could not attach '.basename($path).': '.$e->getMessage());
            }
        }

        return $count;
    }
}
