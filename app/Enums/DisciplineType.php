<?php

namespace App\Enums;

enum DisciplineType: string
{
    case TUL = 'туль';
    case SPARRING = 'спарринг';
    case POWER = 'сила удара';
    case TECH = 'спецтехника';
    case SPEED = 'скоростное набивание';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
