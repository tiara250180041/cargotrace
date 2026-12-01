<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Every number on the dashboard comes from the database (no static values). */
class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $visible = fn () => Shipment::query()->visibleTo($user);

        $total = $visible()->count();

        $byStatusRaw = $visible()->toBase()
            ->select('current_status', DB::raw('count(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $byStatus = [];
        foreach (ShipmentStatus::cases() as $status) {
            $byStatus[$status->value] = (int) ($byStatusRaw[$status->value] ?? 0);
        }

        $nonCancelled = $visible()
            ->where('current_status', '!=', ShipmentStatus::CANCELLED->value)
            ->count();

        $everDelayed = $visible()
            ->where('is_delayed', true)
            ->where('current_status', '!=', ShipmentStatus::CANCELLED->value)
            ->count();

        $delivered = $byStatus[ShipmentStatus::DELIVERED->value];

        $deliveredOnTime = $visible()
            ->where('current_status', ShipmentStatus::DELIVERED->value)
            ->where('is_delayed', false)
            ->count();

        $avgDelay = $visible()
            ->where('is_delayed', true)
            ->avg('delay_minutes');

        // Exceptions that belong to shipments this user may see.
        $exceptions = fn () => ShipmentException::query()
            ->whereIn('shipment_id', $visible()->select('shipments.id'));

        $openExceptions = $exceptions()
            ->where('status', '!=', ExceptionStatus::RESOLVED->value)
            ->count();

        $shipmentsWithException = $exceptions()
            ->distinct()
            ->count('shipment_id');

        $resolved = $exceptions()
            ->where('status', ExceptionStatus::RESOLVED->value)
            ->whereNotNull('resolved_at')
            ->get(['detected_at', 'resolved_at']);

        $avgResolutionHours = $resolved->isEmpty()
            ? null
            : round(
                $resolved->avg(
                    fn ($e) => $e->detected_at->diffInMinutes($e->resolved_at, true)
                ) / 60,
                1
            );

        $byCarrier = $visible()->toBase()
            ->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->groupBy('carriers.id', 'carriers.name')
            ->select(
                'carriers.name',
                DB::raw('count(*) as total'),
                DB::raw('sum(case when shipments.is_delayed = 1 then 1 else 0 end) as delayed_count')
            )
            ->orderBy('carriers.name')
            ->get()
            ->map(fn ($row) => [
                'carrier' => $row->name,
                'total' => (int) $row->total,
                'delayed' => (int) $row->delayed_count,
                'delay_rate' => $row->total > 0
                    ? round($row->delayed_count / $row->total * 100, 1)
                    : 0.0,
            ])->all();

        $modeRows = $visible()->toBase()
            ->select('transport_mode', DB::raw('count(*) as total'),
                DB::raw("sum(case when current_status = 'IN_TRANSIT' then 1 else 0 end) as in_transit"))
            ->groupBy('transport_mode')->get()->keyBy('transport_mode');
        $byMode = [];
        foreach (\App\Enums\TransportMode::cases() as $mode) {
            $row = $modeRows[$mode->value] ?? null;
            $byMode[$mode->value] = ['total' => (int) ($row->total ?? 0), 'in_transit' => (int) ($row->in_transit ?? 0)];
        }

        return [
            'by_mode' => $byMode,
            'totals' => [
                'total' => $total,
                'in_transit' => $byStatus[ShipmentStatus::IN_TRANSIT->value],
                'delivered' => $delivered,
                'delayed' => $visible()->activeDelayed()->count(),
                'open_exceptions' => $openExceptions,
            ],
            'by_status' => $byStatus,
            'by_carrier' => $byCarrier,
            'rates' => [
                'delay_rate_percent' => $nonCancelled > 0
                    ? round($everDelayed / $nonCancelled * 100, 1)
                    : 0.0,
                'exception_rate_percent' => $total > 0
                    ? round($shipmentsWithException / $total * 100, 1)
                    : 0.0,
                'on_time_delivery_rate_percent' => $delivered > 0
                    ? round($deliveredOnTime / $delivered * 100, 1)
                    : null,
                'average_delay_minutes' => $avgDelay !== null
                    ? (int) round($avgDelay)
                    : null,
                'average_exception_resolution_hours' => $avgResolutionHours,
            ],
        ];
    }
}