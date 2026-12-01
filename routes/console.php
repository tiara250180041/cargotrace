<?php

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
 | Delay is time-dependent: a shipment whose ETA passes becomes "delayed" without
 | anyone touching it. This command re-evaluates all active shipments (scheduled hourly).
 | Run the scheduler with: php artisan schedule:work   (or a cron entry for schedule:run)
 */
Artisan::command('shipments:refresh-delays', function (EtaService $eta) {
    $count = 0;

    Shipment::query()
        ->whereNotIn('current_status', [ShipmentStatus::DELIVERED->value, ShipmentStatus::CANCELLED->value])
        ->each(function (Shipment $shipment) use ($eta, &$count) {
            $eta->apply($shipment);
            if ($shipment->isDirty()) {
                $shipment->save();
                $count++;
            }
        });

    $this->info("Delay status refreshed. {$count} shipment(s) changed.");
})->purpose('Re-evaluate delay status of all active shipments');

Artisan::command('cargotrace:seed-if-empty', function () {
    if (\App\Models\User::query()->exists()) {
        $this->info('Database already has data; demo seed skipped.');

        return;
    }
    $this->call('db:seed', ['--force' => true]);
})->purpose('Seed demo data only when the database is empty');

/*
 | News: warms the cache (feeds + photos) of every category so the News page is instant and always current.
 | Pages also refresh themselves every NEWS_CACHE_MINUTES when somebody opens them.
 */
Artisan::command('news:refresh', function (\App\Services\NewsFeedService $feeds) {
    $total = 0;
    foreach (['id', 'global'] as $region) {
        foreach (array_keys(config('news.categories')) as $cat) {
            $total += $feeds->withPhotos($feeds->headlines($cat, $region, true))->count();
        }
    }
    $this->info("News refreshed: {$total} articles with photos.");
})->purpose('Download the latest real news (RSS + Google/Bing News) with photos');

Schedule::command('shipments:refresh-delays')->hourly();
Schedule::command('news:refresh')->everyFifteenMinutes();
