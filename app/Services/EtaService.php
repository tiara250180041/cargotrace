<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Support\DelayAssessment;
use DateTimeInterface;

/**
 * Deterministic ETA / delay rules (no AI/ML).
 *
 *   delay      = comparison time - expected arrival   (in whole minutes)
 *   delayed    = delay > grace_minutes
 *   severity   = LOW    if delay <= low_max_hours
 *                MEDIUM if delay <= threshold_hours      (group parameter)
 *                HIGH   otherwise
 *
 * "comparison time" is:
 *   - actual arrival time, once the shipment is DELIVERED;
 *   - otherwise the estimated arrival (ETA), or "now" if the ETA already passed.
 */
class EtaService
{
    /** @var array{grace_minutes:int|float, low_max_hours:int|float, threshold_hours:int|float} */
    private array $config;

    /**
     * @param  array<string, int|float>|null  $config  Override thresholds (used by unit tests).
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? config('cargotrace.delay');
    }

    /**
     * Pure calculation: no database, no framework. Easy to unit test.
     */
    public function assess(
        DateTimeInterface $expectedArrival,
        DateTimeInterface $comparisonTime,
        string $basis = 'estimasi tiba (ETA)'
    ): DelayAssessment {
        $seconds = $comparisonTime->getTimestamp() - $expectedArrival->getTimestamp();
        $minutes = $seconds > 0 ? intdiv($seconds, 60) : 0;
        $grace = (int) $this->config['grace_minutes'];
        $lowMax = (float) $this->config['low_max_hours'];
        $threshold = (float) $this->config['threshold_hours'];

        $values = [
            'expected_arrival' => $expectedArrival->format('Y-m-d H:i'),
            'compared_with' => $comparisonTime->format('Y-m-d H:i'),
            'basis' => $basis,
            'delay_minutes' => $minutes,
            'grace_minutes' => $grace,
            'low_max_hours' => $lowMax,
            'threshold_hours' => $threshold,
        ];

        if ($minutes <= $grace) {
            return new DelayAssessment(
                false,
                0,
                null,
                sprintf(
                    'Tepat waktu: %s (%s) tidak lebih lambat dari perkiraan tiba %s.',
                    $basis,
                    $comparisonTime->format('Y-m-d H:i'),
                    $expectedArrival->format('Y-m-d H:i')
                ),
                $values
            );
        }

        $hours = $minutes / 60;
        $severity = match (true) {
            $hours <= $lowMax => Severity::LOW,
            $hours <= $threshold => Severity::MEDIUM,
            default => Severity::HIGH,
        };

        $reason = sprintf(
            'Terlambat %s: %s (%s) lebih lambat dari perkiraan tiba %s. '
            .'Aturan: RENDAH <= %s jam, SEDANG <= %s jam, TINGGI > %s jam => %s.',
            self::formatDuration($minutes),
            $basis,
            $comparisonTime->format('Y-m-d H:i'),
            $expectedArrival->format('Y-m-d H:i'),
            self::trim($lowMax),
            self::trim($threshold),
            self::trim($threshold),
            $severity->label()
        );

        return new DelayAssessment(true, $minutes, $severity, $reason, $values);
    }

    /**
     * Assess a shipment without changing it.
     */
    public function assessShipment(Shipment $shipment, ?DateTimeInterface $now = null): DelayAssessment
    {
        $expected = $shipment->expected_arrival_at;

        if ($shipment->current_status === ShipmentStatus::CANCELLED) {
            return new DelayAssessment(false, 0, null, 'Pengiriman dibatalkan; keterlambatan tidak dilacak.');
        }

        if ($shipment->current_status === ShipmentStatus::DELIVERED) {
            return $this->assess($expected, $shipment->actual_arrival_at ?? $expected, 'waktu tiba sebenarnya');
        }

        $now ??= now();
        $eta = $shipment->estimated_arrival_at ?? $expected;

        if ($now->getTimestamp() > $eta->getTimestamp()) {
            return $this->assess($expected, $now, 'waktu sekarang (kedatangan sudah lewat)');
        }

        return $this->assess($expected, $eta, 'estimasi tiba (ETA)');
    }

    /**
     * Assess and store the delay fields on the model (caller saves).
     */
    public function apply(Shipment $shipment, ?DateTimeInterface $now = null): DelayAssessment
    {
        $assessment = $this->assessShipment($shipment, $now);

        $shipment->is_delayed = $assessment->isDelayed;
        $shipment->delay_minutes = $assessment->delayMinutes;
        $shipment->delay_severity = $assessment->severity;

        return $assessment;
    }

    public static function formatDuration(int $minutes): string
    {
        return intdiv($minutes, 60).' jam '.($minutes % 60).' mnt';
    }

    private static function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
