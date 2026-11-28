<?php

namespace App\Enums;

/**
 * OPEN -> INVESTIGATING -> RESOLVED  (OPEN may also jump straight to RESOLVED).
 * RESOLVED is terminal; a new exception must be raised instead of re-opening.
 */
enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::OPEN => [self::INVESTIGATING, self::RESOLVED],
            self::INVESTIGATING => [self::RESOLVED],
            self::RESOLVED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return $next === $this || in_array($next, $this->allowedNext(), true);
    }

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
