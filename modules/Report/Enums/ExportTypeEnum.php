<?php

namespace Modules\Report\Enums;

use Modules\Shared\Traits\EnumTrait;

enum ExportTypeEnum: string
{
    use EnumTrait;

    case FIELD_HARVEST = 'field_harvest';
    case TECHNICAL_VISIT = 'technical_visit';

    public static function getLabel(string|self $enum): string
    {
        if (! $enum instanceof self) {
            $enum = self::from($enum);
        }

        return match ($enum) {
            self::FIELD_HARVEST => 'Colheita de Campo',
            self::TECHNICAL_VISIT => 'Visita Técnica',
        };
    }
}
