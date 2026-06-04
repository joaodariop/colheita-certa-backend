<?php

namespace Modules\Report\Enums;

use Modules\Shared\Traits\EnumTrait;

enum ReportExportStatusEnum: string
{
    use EnumTrait;

    case PENDING = 'pending';     // Report is pending generation.
    case GENERATED = 'generated'; // Report has been generated.
    case FAILED = 'failed';       // Report generation failed.

    public static function getLabel(string|self $enum): string
    {
        if (! $enum instanceof self) {
            $enum = self::from($enum);
        }

        return match ($enum) {
            self::PENDING => 'Pendente',
            self::GENERATED => 'Gerado',
            self::FAILED => 'Falhou',
        };
    }
}
