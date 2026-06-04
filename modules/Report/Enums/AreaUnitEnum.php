<?php

namespace Modules\Report\Enums;

use Modules\Shared\Traits\EnumTrait;

enum AreaUnitEnum: string
{
    use EnumTrait;

    case SQUARE_METER = 'm²';
    case HECTARE = 'ha';
    case ACRE = 'ac';
    case ARE = 'a';
    case SQUARE_KILOMETER = 'km²';
    case SQUARE_CENTIMETER = 'cm²';

    case ALQUEIRE_PAULISTA = 'alq. (SP)';
    case ALQUEIRE_MINEIRO = 'alq. (MG)';
    case ALQUEIRE_BAIANO = 'alq. (BA)';
    case ALQUEIRE_GOIANO = 'alq. (GO)';

    public static function getMeterFactor(string|self $enum): float
    {
        if (!$enum instanceof self) {
            $enum = self::from($enum);
        }

        // todo: Conferir valores

        return match ($enum) {
            self::SQUARE_METER => 1,
            self::HECTARE => 10000,
            self::ACRE => 4046.86,
            self::ARE => 100,
            self::SQUARE_KILOMETER => 1000000,
            self::SQUARE_CENTIMETER => 0.0001,
            self::ALQUEIRE_PAULISTA => 24200,
            self::ALQUEIRE_MINEIRO => 48400,
            self::ALQUEIRE_BAIANO => 33000,
            self::ALQUEIRE_GOIANO => 48000,
        };
    }

    public static function getLabel(string|self $enum): string
    {
        if (!$enum instanceof self) {
            $enum = self::from($enum);
        }

        return match ($enum) {
            self::SQUARE_METER => 'Metro Quadrado',
            self::HECTARE => 'Hectare',
            self::ACRE => 'Acre',
            self::ARE => 'Are',
            self::SQUARE_KILOMETER => 'Quilômetro Quadrado',
            self::SQUARE_CENTIMETER => 'Centímetro Quadrado',
            self::ALQUEIRE_PAULISTA => 'Alqueire Paulista',
            self::ALQUEIRE_MINEIRO => 'Alqueire Mineiro',
            self::ALQUEIRE_BAIANO => 'Alqueire Baiano',
            self::ALQUEIRE_GOIANO => 'Alqueire Goiano',
        };
    }
}
