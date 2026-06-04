<?php

namespace Modules\Support\Enums;

use Modules\Shared\Traits\EnumTrait;

enum TicketStatusEnum: string
{
    use EnumTrait;

    case OPEN = 'open';
    case ANSWERED = 'answered';
    case CUSTOMER_REPLY = 'customer_reply';
    case CLOSED = 'closed';
    case ON_HOLD = 'on_hold';
    case IN_PROGRESS = 'in_progress';

    public static function getLabel(string|self $enum): string
    {
        if (!$enum instanceof self) {
            $enum = self::from($enum);
        }

        return match ($enum) {
            self::OPEN => 'Aberto',
            self::ANSWERED => 'Respondido',
            self::CUSTOMER_REPLY => 'Resposta do cliente',
            self::CLOSED => 'Fechado',
            self::ON_HOLD => 'Em espera',
            self::IN_PROGRESS => 'Em progresso',
        };
    }
}
