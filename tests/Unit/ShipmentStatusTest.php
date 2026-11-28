<?php

namespace Tests\Unit;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public function test_valid_happy_path_transitions(): void
    {
        $this->assertTrue(ShipmentStatus::CREATED->canTransitionTo(ShipmentStatus::BOOKED));
        $this->assertTrue(ShipmentStatus::BOOKED->canTransitionTo(ShipmentStatus::PICKED_UP));
        $this->assertTrue(ShipmentStatus::PICKED_UP->canTransitionTo(ShipmentStatus::IN_TRANSIT));
        $this->assertTrue(ShipmentStatus::IN_TRANSIT->canTransitionTo(ShipmentStatus::DELIVERED));
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transitions_are_rejected(ShipmentStatus $from, ShipmentStatus $to): void
    {
        $this->assertFalse($from->canTransitionTo($to));
    }

    public static function invalidTransitions(): array
    {
        return [
            'skip booking' => [ShipmentStatus::CREATED, ShipmentStatus::IN_TRANSIT],
            'skip to delivered' => [ShipmentStatus::CREATED, ShipmentStatus::DELIVERED],
            'backwards' => [ShipmentStatus::IN_TRANSIT, ShipmentStatus::BOOKED],
            'delivered back to created' => [ShipmentStatus::DELIVERED, ShipmentStatus::CREATED],
            'delivered to in transit' => [ShipmentStatus::DELIVERED, ShipmentStatus::IN_TRANSIT],
            'cancel after pickup' => [ShipmentStatus::PICKED_UP, ShipmentStatus::CANCELLED],
            'cancelled reopened' => [ShipmentStatus::CANCELLED, ShipmentStatus::CREATED],
        ];
    }

    public function test_terminal_statuses(): void
    {
        $this->assertTrue(ShipmentStatus::DELIVERED->isTerminal());
        $this->assertTrue(ShipmentStatus::CANCELLED->isTerminal());
        $this->assertFalse(ShipmentStatus::IN_TRANSIT->isTerminal());
    }

    public function test_exception_status_flow(): void
    {
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::INVESTIGATING));
        $this->assertTrue(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::OPEN));
        $this->assertFalse(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::OPEN));
    }
}
