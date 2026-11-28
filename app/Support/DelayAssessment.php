<?php

namespace App\Support;

use App\Enums\Severity;

/**
 * Immutable result of an ETA / delay calculation.
 * Carries the reason and the values used, so the UI/API can explain it.
 */
final class DelayAssessment
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly bool $isDelayed,
        public readonly int $delayMinutes,
        public readonly ?Severity $severity,
        public readonly string $reason,
        public readonly array $values = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'is_delayed' => $this->isDelayed,
            'delay_minutes' => $this->delayMinutes,
            'severity' => $this->severity?->value,
            'reason' => $this->reason,
            'values' => $this->values,
        ];
    }
}
