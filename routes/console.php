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

Schedule::command('shipments:refresh-delays')->hourly();
