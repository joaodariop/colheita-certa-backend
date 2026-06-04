<?php

namespace Modules\Report\Enums;

use Modules\Shared\Traits\EnumTrait;

/**
 * ReportKindEnum — discriminador conceitual entre Relatórios de Safra
 * (field_harvest, quantitativos, fonte de Insights) e Visitas Técnicas
 * (technical_visit, descritivos, fora de Insights).
 *
 * Decisão arquitetural ativa:
 *   - MESMA collection Mongo `reports` armazena ambos
 *   - Coluna `kind` discrimina (string, sem constraint DB nativa — é Mongo)
 *   - Mobile mantém schemas Realm distintos (UX local-first), mas mescla na sync
 *   - Insights (Modules\Intelligence) SEMPRE filtram kind=field_harvest
 *
 * Memória: feedback_colheita_certa_visitas_tecnicas_separadas
 */
enum ReportKindEnum: string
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
            self::FIELD_HARVEST => 'Relatório de Safra',
            self::TECHNICAL_VISIT => 'Visita Técnica',
        };
    }

    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
