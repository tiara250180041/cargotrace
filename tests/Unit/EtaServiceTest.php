<?php

namespace Tests\Unit;

use App\Enums\Severity;
use App\Services\EtaService;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Pure unit tests of the delay rules: no database, no framework. */
class EtaServiceTest extends TestCase
{
    private function service(float $threshold = 24, int $grace = 0): EtaService
    {
        return new EtaService(['grace_minutes' => $grace, 'low_max_hours' => 6, 'threshold_hours' => $threshold]);
    }

    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time);
    }

    public function test_eta_equal_to_expected_is_on_time(): void
    {
        $r = $this->service()->assess($this->at('2026-06-10 12:00'), $this->at('2026-06-10 12:00'));

        $this->assertFalse($r->isDelayed);
        $this->assertSame(0, $r->delayMinutes);
        $this->assertNull($r->severity);
    }

    public function test_early_arrival_is_on_time(): void
    {
        $r = $this->service()->assess($this->at('2026-06-10 12:00'), $this->at('2026-06-09 08:00'));

        $this->assertFalse($r->isDelayed);
        $this->assertSame(0, $r->delayMinutes);
    }

    #[DataProvider('severityBoundaries')]
    public function test_severity_boundaries(string $eta, Severity $expected, int $minutes): void
    {
        $r = $this->service()->assess($this->at('2026-06-10 00:00'), $this->at($eta));

        $this->assertTrue($r->isDelayed);
        $this->assertSame($minutes, $r->delayMinutes);
        $this->assertSame($expected, $r->severity);
    }

    public static function severityBoundaries(): array
    {
        return [
            '1 minute late => LOW' => ['2026-06-10 00:01', Severity::LOW, 1],
            'exactly 6h => LOW' => ['2026-06-10 06:00', Severity::LOW, 360],
            '6h 1m => MEDIUM' => ['2026-06-10 06:01', Severity::MEDIUM, 361],
            'exactly 24h => MEDIUM' => ['2026-06-11 00:00', Severity::MEDIUM, 1440],
            '24h 1m => HIGH' => ['2026-06-11 00:01', Severity::HIGH, 1441],
            '3 days => HIGH' => ['2026-06-13 00:00', Severity::HIGH, 4320],
        ];
    }

    public function test_group_threshold_is_configurable(): void
    {
        // Group scenario with a 12 hour threshold: 13h late is already HIGH.
        $r = $this->service(threshold: 12)->assess($this->at('2026-06-10 00:00'), $this->at('2026-06-10 13:00'));
        $this->assertSame(Severity::HIGH, $r->severity);

        // Same delay with the default 24h threshold is only MEDIUM.
        $r = $this->service(threshold: 24)->assess($this->at('2026-06-10 00:00'), $this->at('2026-06-10 13:00'));
        $this->assertSame(Severity::MEDIUM, $r->severity);
    }

    public function test_grace_period_ignores_small_delays(): void
    {
        $r = $this->service(grace: 30)->assess($this->at('2026-06-10 00:00'), $this->at('2026-06-10 00:20'));
        $this->assertFalse($r->isDelayed);

        $r = $this->service(grace: 30)->assess($this->at('2026-06-10 00:00'), $this->at('2026-06-10 00:45'));
        $this->assertTrue($r->isDelayed);
    }

    public function test_reason_explains_the_values_used(): void
    {
        $r = $this->service()->assess($this->at('2026-06-10 00:00'), $this->at('2026-06-10 08:30'), 'estimasi tiba (ETA)');

        $this->assertStringContainsString('8 jam 30 mnt', $r->reason);
        $this->assertStringContainsString('SEDANG', $r->reason);
        $this->assertStringContainsString('2026-06-10 00:00', $r->reason);
        $this->assertSame(510, $r->values['delay_minutes']);
        $this->assertEquals(24.0, $r->values['threshold_hours']);
    }

    public function test_format_duration(): void
    {
        $this->assertSame('0 jam 5 mnt', EtaService::formatDuration(5));
        $this->assertSame('25 jam 1 mnt', EtaService::formatDuration(1501));
    }
}
