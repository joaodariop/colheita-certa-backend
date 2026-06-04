<?php

namespace Modules\Support\Enums;

use Modules\Shared\Traits\EnumTrait;

enum TicketPriorityEnum: int
{
    use EnumTrait;

    case LOW = 1;
    case MEDIUM = 2;
    case HIGH = 3;

    public function toString(): string
    {
        return match ($this) {
            self::LOW => 'low',
            self::MEDIUM => 'medium',
            self::HIGH => 'high',
        };
    }

    public static function tryFromValue(int|string $priority): ?self
    {
        return is_numeric($priority)
            ? self::tryFrom((int)$priority)
            : self::tryFromString($priority);
    }

    public static function tryFromString(string $priority): ?self
    {
        return match (strtolower($priority)) {
            'low' => self::LOW,
            'medium' => self::MEDIUM,
            'high' => self::HIGH,
            default => null,
        };
    }

    public static function getLabel(int|self $enum): string
    {
        if (!$enum instanceof self) {
            $enum = self::from($enum);
        }

        return match ($enum) {
            self::LOW => 'Baixa',
            self::MEDIUM => 'Média',
            self::HIGH => 'Alta',
        };
    }
}
